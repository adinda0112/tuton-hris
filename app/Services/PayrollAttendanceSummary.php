<?php
namespace App\Services;

use App\Models\{User, WorkRequest, WorkSchedule};
use Illuminate\Support\Facades\Gate;

class PayrollAttendanceSummary {
    public function forEmployee(User $actor, int $employee, string $from, string $until): array {
        Gate::forUser($actor)->authorize('access-payroll');
        $schedules = WorkSchedule::where('employee_id',$employee)->whereBetween('work_date',[$from,$until])->where('is_working',true);
        $overview = app(AttendanceOverview::class);
        $summary = $overview->summary(clone $schedules);
        $summary['working_days'] = (clone $schedules)->count();
        $summary['late_minutes'] = (clone $schedules)->with('attendance')->get()->sum(fn($shift)=>$shift->attendance?->late_minutes ?? 0);
        $summary['approved_overtime_minutes'] = (int) WorkRequest::where('employee_id',$employee)->where('status','approved')
            ->where('category','overtime')->whereBetween('from',[$from,$until])->sum('approved_minutes');
        $summary['approved_corrections'] = \Illuminate\Support\Facades\DB::table('attendance_corrections')
            ->where('status','approved')->whereIn('work_schedule_id',(clone $schedules)->select('id'))->count();

        foreach (['incomplete','upcoming'] as $status) {
            $summary[$status] = $overview->filter(clone $schedules,$status)->count();
        }
        $summary['pending_requests'] = WorkRequest::where('employee_id',$employee)->where('status','pending')
            ->where('from','<=',$until)->where('until','>=',$from)->count();
        $summary['conflicts'] = (clone $schedules)->whereHas('attendance')->whereHas('approvedAbsences')->count();
        $summary['demo_records'] = (clone $schedules)->whereHas('attendance',fn ($q) =>
            $q->where('check_in_source','demo')->orWhere('check_out_source','demo'))->count();
        $summary['pending_requests'] += \Illuminate\Support\Facades\DB::table('attendance_corrections')
            ->where('status','pending')->whereIn('work_schedule_id',(clone $schedules)->select('id'))->count();
        $source = (clone $schedules)->with(['attendance','approvedAbsences'])->orderBy('work_date')->orderBy('id')->get()
            ->map(fn ($row) => [$row->getAttributes(), $row->attendance?->getAttributes(),
                $row->approvedAbsences->sortBy('id')->map(fn ($absence) => $absence->only(['id','category','status','updated_at']))->values()->all()]);
        $overtime = WorkRequest::where('employee_id',$employee)->where('category','overtime')->where('status','approved')
            ->whereBetween('from',[$from,$until])->orderBy('id')->get(['id','starts_at','ends_at','approved_minutes','updated_at']);
        $summary['source_digest'] = hash('sha256',json_encode([$source,$overtime],JSON_THROW_ON_ERROR));
        return $summary;
    }
}