<?php
namespace App\Http\Controllers;

use App\Models\{Employee, User, WorkRequest, WorkRequestType};
use App\Services\WorkRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\Rule;
use Throwable;

class WorkRequestController extends Controller {
    public function create(Request $request) {
        $office = $request->routeIs('office.*');
        return view('work-requests.create',[
            'office'=>$office,
            'types'=>WorkRequestType::where('active',true)->orderBy('name')->get(),
            'employees'=>$office ? Employee::where('is_active',true)->orderBy('name')->get() : collect(),
        ]);
    }
    public function index(Request $request, WorkRequests $service) {
        $office = $request->routeIs('office.*');
        $employee = $request->user()->employee_id;
        $filters = $request->validate([
            'category'=>['nullable','in:permission,sick,leave,overtime'], 'status'=>['nullable','in:pending,approved,rejected,cancelled'],
            'month'=>['nullable','date_format:Y-m'], 'department'=>['nullable','integer'],
            'type'=>['nullable','integer'], 'q'=>['nullable','string','max:100'],
        ]);
        $query = WorkRequest::with(['employee.position.department','type','requester'])->when(!$office,fn($q)=>$q->where('employee_id',$employee));
        foreach (['category'=>'category','status'=>'status','type'=>'work_request_type_id'] as $key=>$column) {
            if (!empty($filters[$key])) $query->where($column,$filters[$key]);
        }
        if (!empty($filters['month'])) {
            $start = \Carbon\CarbonImmutable::parse($filters['month'].'-01');
            $query->where('from','<=',$start->endOfMonth()->toDateString())->where('until','>=',$start->toDateString());
        }
        if ($office && !empty($filters['department'])) $query->whereHas('employee.position',fn($q)=>$q->where('department_id',$filters['department']));
        if ($office && !empty($filters['q'])) $query->whereHas('employee',fn($q)=>$q->where('name','like','%'.$filters['q'].'%')->orWhere('employee_number','like','%'.$filters['q'].'%'));
        $counts = (clone $query)->reorder()->toBase()->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total','status');
        return view('work-requests.index',[
            'office'=>$office,'records'=>$query->latest()->paginate(15)->withQueryString(),
            'types'=>WorkRequestType::orderBy('name')->get(),
            'employees'=>$office ? Employee::where('is_active',true)->orderBy('name')->get() : collect(),
            'departments'=>$office ? \App\Models\Department::orderBy('name')->get() : collect(),
            'counts'=>$counts,'balance'=>!$office && $employee ? $service->balance($employee,now('Asia/Jakarta')->year) : null,
            'requested'=>(clone $query)->sum('minutes'),'approved'=>(clone $query)->where('status','approved')->sum('approved_minutes'),
        ]);
    }

    public function store(Request $request, WorkRequests $service) {
        $office = $request->routeIs('office.*');
        $data = $request->validate([
            'employee_id'=>[$office?'required':'prohibited','nullable','integer'],
            'type'=>['required','integer'],'from'=>['required','date_format:Y-m-d'],
            'until'=>['required','date_format:Y-m-d','after_or_equal:from'],
            'reason'=>['required','string','max:1000'],'confirmed'=>['accepted'],
            'start'=>['nullable','date_format:Y-m-d\TH:i'],'end'=>['nullable','date_format:Y-m-d\TH:i'],
            'attachment'=>['nullable','file','mimes:pdf,jpg,jpeg,png','max:4096'],
        ]);
        $employee = Employee::findOrFail($office ? $data['employee_id'] : $request->user()->employee_id);
        $path = $request->file('attachment')?->store('attachments','work-requests');
        abort_if($path === false,503);
        try {
            $record = $service->submit($employee,$request->user(),$data,$path);
        } catch (Throwable $error) {
            if ($path) Storage::disk('work-requests')->delete($path);
            throw $error;
        }
        return redirect()->route(($office?'office':'employee').'.work-requests.show',$record)->with('status','Pengajuan dikirim.');
    }

    public function show(Request $request, WorkRequest $record, WorkRequests $service) {
        $office = $this->authorizeRecord($request,$record);
        return response()->view('work-requests.show',[
            'record'=>$record->load(['employee','type','schedules.attendance','requester']),
            'office'=>$office,'review'=>$office && $service->canReview($request->user()) && $request->user()->id !== $record->requested_by
                && $request->user()->employee_id !== $record->employee_id,
            'timeline'=>DB::table('work_request_reviews')->join('users','users.id','=','user_id')
                ->where('work_request_id',$record->id)->orderBy('work_request_reviews.id')->get(['work_request_reviews.*','users.name']),
        ])->header('Cache-Control','private, no-store');
    }

    public function attachment(Request $request, WorkRequest $record) {
        $this->authorizeRecord($request,$record);
        abort_unless($record->attachment && Storage::disk('work-requests')->exists($record->attachment),404);
        return Storage::disk('work-requests')->download($record->attachment,'dokumen-pengajuan.'.pathinfo($record->attachment,PATHINFO_EXTENSION),[
            'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Type'=>'application/octet-stream',
        ]);
    }

    public function decide(Request $request, WorkRequest $record, WorkRequests $service) {
        $this->authorizeRecord($request,$record);
        $data = $request->validate(['decision'=>['required','in:approved,rejected,cancelled'],
            'notes'=>['required','string','max:500'],'minutes'=>['nullable','integer','min:1','max:720']]);
        $service->decide($record,$request->user(),$data['decision'],$data['notes'],$data['minutes']??null);
        return back()->with('status','Keputusan tercatat.');
    }

    public function settings(Request $request, WorkRequests $service) {
        $employee = $request->validate(['employee'=>['nullable','integer']])['employee']??null;
        return view('work-requests.settings',[
            'types'=>WorkRequestType::orderBy('name')->get(),'employees'=>Employee::orderBy('name')->get(),
            'offices'=>User::where('role','office')->orderBy('name')->get(),
            'reviewers'=>DB::table('work_request_reviewers')->pluck('user_id')->all(),
            'ledger'=>DB::table('leave_ledger')->join('employees','employees.id','=','employee_id')
                ->when($employee,fn($q)=>$q->where('employee_id',$employee))->latest('leave_ledger.id')
                ->paginate(25,['leave_ledger.*','employees.name'])->withQueryString(),
        ]);
    }

    public function type(Request $request, ?WorkRequestType $type = null) {
        $data = $request->validate(['code'=>['required','alpha_dash','max:24',Rule::unique('work_request_types','code')->ignore($type?->id)],
            'name'=>['required','string','max:100'],'category'=>['required','in:permission,sick,leave,overtime'],
            'terms'=>['nullable','string','max:1000']]);
        foreach (['active','uses_balance','attachment_required','retroactive'] as $key) $data[$key] = $request->boolean($key);
        $data['uses_balance'] = $data['uses_balance'] && $data['category'] === 'leave';
        DB::transaction(function () use($request,$type,$data) {
            $type = $type?->exists ? WorkRequestType::lockForUpdate()->findOrFail($type->id) : new WorkRequestType;
            $type->fill($data)->save();
            \App\Models\AuditLog::record($request->user(),'work_request.type_saved',$type);
        });
        return back()->with('status','Jenis disimpan.');
    }

    public function adjust(Request $request, WorkRequests $service) {
        $data = $request->validate(['employee_id'=>['required','integer'],'year'=>['required','integer','between:2000,2200'],
            'days'=>['required','integer','between:-366,366','not_in:0'],'notes'=>['required','string','max:250']]);
        DB::transaction(function () use($request,$data,$service) {
            $employee = Employee::lockForUpdate()->findOrFail($data['employee_id']);
            $balance = $service->balance($employee->id,(int)$data['year']);
            if ($balance['remaining'] + $data['days'] < $balance['reserved']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['days'=>'Saldo tidak dapat kurang dari reservasi.']);
            }
            DB::table('leave_ledger')->insert($data+['user_id'=>$request->user()->id,'kind'=>'adjustment','created_at'=>now(),'updated_at'=>now()]);
            \App\Models\AuditLog::record($request->user(),'work_request.balance_adjusted',$employee);
        },3);
        return back()->with('status','Saldo disesuaikan.');
    }

    public function reviewer(Request $request) {
        $data = $request->validate(['user_id'=>['required','integer'],'enabled'=>['required','boolean']]);
        DB::transaction(function () use($request,$data) {
            $user = User::where('role','office')->lockForUpdate()->findOrFail($data['user_id']);
            if ($data['enabled']) DB::table('work_request_reviewers')->insertOrIgnore(['user_id'=>$user->id]);
            else DB::table('work_request_reviewers')->where('user_id',$user->id)->delete();
            \App\Models\AuditLog::record($request->user(),'work_request.reviewer_changed',$user);
        });
        return back()->with('status','Izin peninjauan diperbarui.');
    }

    private function authorizeRecord(Request $request, WorkRequest $record): bool {
        $office = $request->routeIs('office.*');
        abort_unless($office || $request->user()->employee_id === $record->employee_id,404);
        return $office;
    }
}
