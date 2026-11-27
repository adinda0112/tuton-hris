<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, WorkSchedule};
use App\Services\{AttendanceDemo, AttendanceOverview};
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __invoke(Request $request, AttendanceOverview $overview)
    {
        abort_if($request->isMethod('GET') && $request->filled('format'),405);
        abort_if($request->isMethod('POST') && !$request->filled('format'),422);
        $data = $request->validate([
            'from'=>['nullable','date_format:Y-m-d'], 'until'=>['nullable','date_format:Y-m-d'],
            'department'=>['nullable','integer'], 'employee'=>['nullable','integer'],
            'position'=>['nullable','integer'], 'location'=>['nullable','integer'], 'shift'=>['nullable','integer'],
            'q'=>['nullable','string','max:100'],
            'format'=>['nullable','in:csv,pdf,xlsx'],
        ]);
        $today = CarbonImmutable::today('Asia/Jakarta');
        $from = $data['from'] ?? $today->startOfMonth()->toDateString();
        $until = $data['until'] ?? $today->toDateString();
        $days = CarbonImmutable::parse($from)->diffInDays($until);
        abort_unless($days >= 0 && $days <= 92, 422, 'Pilih rentang maksimal 93 hari.');
        $query = WorkSchedule::whereBetween('work_date',[$from,$until]);
        foreach (['employee'=>'employee_id','location'=>'work_location_id','shift'=>'work_shift_id'] as $key=>$column) {
            if (isset($data[$key])) $query->where($column,$data[$key]);
        }
        if (isset($data['position'])) $query->whereHas('employee',fn($q)=>$q->where('position_id',$data['position']));
        if (isset($data['department'])) $query->whereHas('employee.position',fn($q)=>$q->where('department_id',$data['department']));
        if (!empty($data['q'])) $query->whereHas('employee',fn($q)=>$q->where(function($nested) use($data) {
            $nested->where('name','like','%'.$data['q'].'%')->orWhere('employee_number','like','%'.$data['q'].'%');
        }));
        $summary = $overview->summary(clone $query);
        foreach (['early','incomplete','off','upcoming'] as $status) $summary[$status]=$overview->filter(clone $query,$status)->count();
        $summary['scheduled'] = (clone $query)->where('is_working',true)->count();
        $summary['on_time'] = max(0,$summary['present']-$summary['late']);
        $summary['attendance_denominator'] = $summary['present']+$summary['absent']+$summary['permission']+$summary['sick']+$summary['leave'];
        $summary['attendance_numerator'] = $summary['present'];
        $trend = $overview->filter(clone $query,'present')->selectRaw('work_date, COUNT(*) AS total')->groupBy('work_date')->orderBy('work_date')->pluck('total','work_date');
        $labels = AttendanceOverview::LABELS + [
            'scheduled'=>'Hari kerja terjadwal','on_time'=>'Tepat waktu',
            'attendance_numerator'=>'Pembilang tingkat kehadiran',
            'attendance_denominator'=>'Penyebut tingkat kehadiran',
        ];
        $list = $query->with(['employee.position.department','attendance','approvedAbsences'])->withCount('corrections')->orderBy('work_date')->orderBy('id');
        $simulation = app(AttendanceDemo::class)->enabled();
        $issued = $today->locale('id')->isoFormat('D MMMM YYYY');
        $context = compact('summary','labels','from','until','data','simulation','issued','trend');
        $headers = ['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'];
        if (!isset($data['format'])) {
            $context['rows']=$list->paginate(25)->withQueryString();
            $context['options'] = [
                'department'=>\App\Models\Department::orderBy('name')->pluck('name','id'),
                'employee'=>\App\Models\Employee::orderBy('name')->pluck('name','id'),
                'position'=>\App\Models\Position::orderBy('name')->pluck('name','id'),
                'location'=>\App\Models\WorkLocation::orderBy('name')->pluck('name','id'),
                'shift'=>\App\Models\WorkShift::orderBy('name')->pluck('name','id'),
            ];
            return response()->view('reports.index',$context,200,$headers);
        }
        $rows = $list->limit(1001)->get();
        abort_if($rows->count()>1000,422,'Persempit filter. Ekspor dibatasi 1.000 penugasan.');
        if ($data['format']==='xlsx') {
            $sheet = [['CV TUTON','Laporan kehadiran',$simulation?'SIMULASI':'Operasional',$from,$until,$issued]];
            foreach (['department','employee','position','location','shift'] as $key) if(isset($data[$key])) $sheet[]=[$key,$data[$key]];
            foreach ($summary as $key=>$count) $sheet[]=[$labels[$key],(int)$count];
            $sheet[]=['Tanggal WIB','ID','Karyawan','Bagian','Status','Menit terlambat','Koreksi'];
            foreach ($rows as $row) $sheet[]=[$row->work_date,$row->employee->employee_number,$row->employee->name,
                $row->employee->position->department->name,AttendanceOverview::label($row),(int)($row->attendance?->late_minutes??0),(int)$row->corrections_count];
            $download = response(app(\App\Services\ReportSpreadsheet::class)->render($sheet),200,$headers+[
                'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition'=>'attachment; filename="laporan-kehadiran.xlsx"',
            ]);
        } elseif ($data['format']==='pdf') {
            $pdf = new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false]);
            $pdf->loadHtml(view('reports.pdf',$context+compact('rows'))->render(),'UTF-8');
            $pdf->setPaper('A4','landscape');
            $pdf->render();
            $download = response($pdf->output(),200,$headers+['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="laporan-kehadiran.pdf"']);
        } else {
            $download = response()->streamDownload(function () use ($context,$rows) {
                $out = fopen('php://output','wb');
                $write = fn(array $cells)=>fputcsv($out,$cells,',','"','');
                $safe = fn($value)=>preg_match('/^[\p{Z}\x00-\x20]*[=+@-]|^[\t\r\n]/u',(string)$value) ? "'".$value : (string)$value;
                $write(['CV TUTON','Laporan kehadiran',$context['simulation']?'SIMULASI':'Operasional',$context['from'],$context['until'],$context['issued']]);
                foreach (['department','employee','position','location','shift'] as $key) if(isset($context['data'][$key])) $write([$key,$safe($context['data'][$key])]);
                foreach ($context['summary'] as $key=>$count) $write([$context['labels'][$key],$count]);
                $write(['Tanggal WIB','ID','Karyawan','Bagian','Status','Menit terlambat','Koreksi']);
                foreach ($rows as $row) $write([$row->work_date,$safe($row->employee->employee_number),$safe($row->employee->name),
                    $safe($row->employee->position->department->name),AttendanceOverview::label($row),$row->attendance?->late_minutes??0,$row->corrections_count]);
                fclose($out);
            },'laporan-kehadiran.csv',$headers+['Content-Type'=>'text/csv; charset=UTF-8']);
        }
        AuditLog::record($request->user(),'reports.attendance_export_'.$data['format'],$request->user());
        return $download;
    }
}
