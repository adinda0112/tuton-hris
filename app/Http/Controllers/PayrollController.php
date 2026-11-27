<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\{AttendanceDemo, Payroll};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $periods = DB::table('payroll_periods')->where('simulation',app(AttendanceDemo::class)->enabled())->latest('id');
        $requested = $request->validate(['period'=>['nullable','integer']])['period'] ?? null;
        $selected = $requested ? (clone $periods)->find($requested) : (clone $periods)->first();
        $entries = $selected ? DB::table('payroll_entries')->where('payroll_period_id',$selected->id)->get() : collect();

        return view('payroll.index',[
            'selected'=>$selected,
            'statuses'=>['draft'=>'Draft','calculated'=>'Dihitung','review'=>'Dalam peninjauan','final'=>'Difinalisasi','paid'=>'Dibayar','cancelled'=>'Dibatalkan'],
            'totals'=>(object)['gross'=>$entries->sum('gross'),'deductions'=>$entries->sum('deductions'),'net'=>$entries->sum('net'),'count'=>$entries->count()],
            'issues'=>$entries->filter(fn($row)=>!$row->snapshot || !empty(json_decode($row->snapshot,true)['warnings']))->count(),
            'periods'=>DB::table('payroll_periods')->where('simulation',app(AttendanceDemo::class)->enabled())->latest('id')->paginate(12),
        ]);
    }

    public function create()
    {
        return view('payroll.create', [
            'employees' => Employee::where('is_active', true)
                ->with('position.department')->orderBy('name')->get(),
            'departments' => \App\Models\Department::orderBy('name')->get(),
        ]);
    }

    public function settings(Request $request)
    {
        $employee = $request->validate(['employee'=>['nullable','integer']])['employee']??null;
        return view('payroll.settings',[
            'components'=>DB::table('salary_components')->orderBy('code')->get(),
            'employees'=>Employee::orderBy('name')->get(),
            'rates'=>DB::table('salary_rates')->join('employees','employees.id','=','salary_rates.employee_id')
                ->join('salary_components','salary_components.id','=','salary_rates.salary_component_id')
                ->when($employee,fn($q)=>$q->where('employee_id',$employee))->latest('effective')
                ->paginate(20,['salary_rates.*','employees.name as employee','salary_components.name as component'])->withQueryString(),
        ]);
    }

    public function component(Request $request, Payroll $service, ?int $component = null)
    {
        $data = $request->validate([
            'code'=>['required','alpha_dash:ascii','max:24',Rule::unique('salary_components','code')->ignore($component)],
            'name'=>['required','string','max:100'],'category'=>['required','in:earning,deduction'],'method'=>['required','in:fixed,manual'],
        ]);
        DB::transaction(function () use ($request,$service,$component,$data) {
            $actor = $service->actor($request->user());
            $data['active'] = $request->boolean('active');
            if ($component) {
                $existing = DB::table('salary_components')->lockForUpdate()->find($component);
                abort_unless($existing,404);
                if (DB::table('salary_rates')->where('salary_component_id',$component)->exists()
                    || DB::table('payroll_adjustments')->where('salary_component_id',$component)->exists()) {
                    $data = ['active'=>$data['active']];
                }
                DB::table('salary_components')->where('id',$component)->update($data+['updated_at'=>now()]);
            } else {
                $component = DB::table('salary_components')->insertGetId($data+['created_at'=>now(),'updated_at'=>now()]);
            }
            $service->audit($actor,$component,'component_saved','salary_component');
        },3);
        return back()->with('status','Komponen disimpan.');
    }

    public function rate(Request $request, Payroll $service)
    {
        $data = $request->validate([
            'employee_id'=>['required','integer'],'salary_component_id'=>['required','integer'],
            'effective'=>['required','date_format:Y-m-d'],'amount'=>['required','integer','min:0','max:100000000000'],
            'reason'=>['required','string','max:250'],
        ]);
        DB::transaction(function () use ($request,$service,$data) {
            $actor = $service->actor($request->user());
            Employee::where('is_active',true)->lockForUpdate()->findOrFail($data['employee_id']);
            $component = DB::table('salary_components')->where('active',true)->where('method','fixed')->lockForUpdate()->find($data['salary_component_id']);
            abort_unless($component,404);
            $id = DB::table('salary_rates')->insertGetId($data+['user_id'=>$actor->id,'created_at'=>now(),'updated_at'=>now()]);
            $service->audit($actor,$id,'rate_added','salary_rate');
        },3);
        return back()->with('status','Konfigurasi bertanggal disimpan.');
    }

    public function store(Request $request, Payroll $service)
    {
        $data = $request->validate([
            'name'=>['required','string','max:100'],'starts_on'=>['required','date_format:Y-m-d'],
            'ends_on'=>['required','date_format:Y-m-d','after_or_equal:starts_on'],
            'payment_on'=>['nullable','date_format:Y-m-d','after_or_equal:ends_on'],
            'employees'=>['required','array','min:1','max:100'],'employees.*'=>['required','integer','distinct'],
        ]);
        if (\Carbon\CarbonImmutable::parse($data['starts_on'])->diffInDays($data['ends_on']) > 30) {
            throw \Illuminate\Validation\ValidationException::withMessages(['ends_on'=>'Periode maksimal 31 hari.']);
        }
        $period = $service->create($request->user(),$data);
        return redirect()->route('office.payroll.period',$period);
    }

    public function period(Request $request, Payroll $service, int $period)
    {
        $period = $service->period($period);
        $filters = $request->validate(['q'=>['nullable','string','max:100'],'status'=>['nullable','in:ready,warning']]);
        $base = DB::table('payroll_entries')->where('payroll_period_id',$period->id);
        $query = (clone $base)->join('employees','employees.id','=','employee_id')
            ->when($filters['q']??null,fn($q,$value)=>$q->where(function($nested) use($value) {
                $nested->where('employees.name','like','%'.$value.'%')->orWhere('employees.employee_number','like','%'.$value.'%');
            }))
            ->when(($filters['status']??null)==='ready',fn($q)=>$q->whereNotNull('payroll_entries.snapshot'))
            ->when(($filters['status']??null)==='warning',fn($q)=>$q->whereNull('payroll_entries.snapshot'));
        return view('payroll.period',[
            'period'=>$period,'entries'=>$query->orderBy('employees.name')->paginate(15,['payroll_entries.*','employees.name','employees.employee_number'])->withQueryString(),
            'totals'=>$base->selectRaw('SUM(gross) AS gross, SUM(deductions) AS deductions, SUM(net) AS net, COUNT(*) AS count')->first(),
        ]);
    }

    public function entry(Payroll $service, int $period, int $entry)
    {
        $period = $service->period($period);
        $row = $this->entryRow($period,$entry);
        $snapshot = json_decode($row->snapshot ?? '{}',true);
        return view('payroll.entry',[
            'period'=>$period,'row'=>$row,'snapshot'=>$snapshot,
            'components'=>DB::table('salary_components')->where('active',true)->where('method','manual')->orderBy('name')->get(),
        ]);
    }

    public function adjust(Request $request, Payroll $service, int $period)
    {
        $data = $request->validate(['entry_id'=>['required','integer'],'component_id'=>['required','integer'],
            'amount'=>['required','integer','min:0','max:100000000000'],'reason'=>['required','string','max:250']]);
        $service->adjust($request->user(),$period,$data);
        return back()->with('status','Penyesuaian tersimpan. Hitung ulang periode.');
    }

    public function change(Request $request, Payroll $service, int $period)
    {
        $data = $request->validate(['action'=>['required','in:calculate,review,finalize,pay,cancel'],
            'confirmed'=>['accepted'],'reference'=>['required_if:action,pay','nullable','string','max:120']]);
        $service->change($request->user(),$period,$data['action'],$data);
        return back()->with('status','Status periode diperbarui.');
    }

    public function export(Request $request, Payroll $service, int $period, string $format, ?int $entry = null)
    {
        $period = $service->period($period);
        $rows = $entry === null
            ? DB::table('payroll_entries')->where('payroll_period_id',$period->id)->orderBy('id')->get()
            : collect([$this->entryRow($period,$entry)]);
        abort_if($rows->isEmpty() || $rows->contains(fn($r)=>!$r->snapshot) || in_array($period->status,['draft','cancelled']),409);
        $service->audit($request->user(),$period->id,'export_'.$format);
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows,$period) {
                $out = fopen('php://output','wb');
                fputcsv($out,['Status dokumen','Periode','ID karyawan','Nama','Bruto (IDR)','Potongan (IDR)','Bersih (IDR)'],',','"','');
                foreach ($rows as $row) {
                    $snap = json_decode($row->snapshot,true);
                    $safe = fn($value) => preg_match('/^[\p{Z}\x00-\x20]*[=+\-@]|^[\t\r\n]/u',$value) ? "'".$value : $value;
                    fputcsv($out,[$period->simulation?'SIMULASI '.$period->status:$period->status,$safe($period->name),
                        $safe($snap['number']),$safe($snap['employee']),$row->gross,$row->deductions,$row->net],',','"','');
                }
                fclose($out);
            },'payroll-'.$period->id.'.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
        }
        abort_unless(class_exists(\Dompdf\Dompdf::class),503,'Renderer PDF belum tersedia.');
        $renderer = new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false]);
        $renderer->loadHtml(view('payroll.pdf',compact('period','rows','entry'))->render(),'UTF-8');
        $renderer->setPaper('A4');
        $renderer->render();
        return response($renderer->output(),200,[
            'Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="payroll-'.$period->id.($entry?'-'.$entry:'').'.pdf"',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }

    private function entryRow(object $period, int $entry): object
    {
        $row = DB::table('payroll_entries')->where('payroll_period_id',$period->id)->find($entry);
        abort_unless($row,404);
        return $row;
    }
}
