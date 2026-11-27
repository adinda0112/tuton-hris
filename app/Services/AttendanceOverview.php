<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Builder;

class AttendanceOverview
{
    public const LABELS = [
        'permission' => 'Izin', 'sick' => 'Sakit', 'leave' => 'Cuti',
        'upcoming' => 'Belum mulai', 'waiting' => 'Belum absen', 'absent' => 'Tidak hadir',
        'present' => 'Hadir', 'late' => 'Terlambat', 'incomplete' => 'Belum lengkap',
        'completed' => 'Sudah pulang', 'early' => 'Pulang lebih awal', 'off' => 'Hari libur',
    ];

    public function filter(Builder $query, string $status): Builder
    {
        $now = now(AttendanceSetting::ZONE)->toDateTimeString();

        return match ($status) {
            'permission', 'sick', 'leave' => $query->whereDoesntHave('attendance')
                ->whereHas('approvedAbsences', fn ($q) => $q->where('category', $status)),
            'off' => $query->where('is_working', false),
            'upcoming' => $query->where('is_working', true)->whereDoesntHave('attendance')->whereDoesntHave('approvedAbsences')->where('starts_at', '>', $now),
            'waiting' => $query->where('is_working', true)->whereDoesntHave('attendance')->whereDoesntHave('approvedAbsences')->where('starts_at', '<=', $now)->where('ends_at', '>', $now),
            'absent' => $query->where('is_working', true)->whereDoesntHave('attendance')->whereDoesntHave('approvedAbsences')->where('ends_at', '<=', $now),
            'present' => $query->whereHas('attendance'),
            'late' => $query->whereHas('attendance', fn ($q) => $q->where('late_minutes', '>', 0)),
            'early' => $query->whereHas('attendance', fn ($q) => $q->where('early_leave_minutes', '>', 0)),
            'completed' => $query->whereHas('attendance', fn ($q) => $q->whereNotNull('check_out_at')),
            'incomplete' => $query->where('ends_at', '<=', $now)->whereHas('attendance', fn ($q) => $q->whereNull('check_out_at')),
            default => $query,
        };
    }

    public function summary(Builder $query): array
    {
        $counts = [];
        foreach (['present', 'late', 'waiting', 'absent', 'permission', 'sick', 'leave'] as $status) {
            $counts[$status] = $this->filter(clone $query, $status)->count();
        }

        return $counts;
    }

    public static function label(WorkSchedule $schedule): string
    {
        $now = now(AttendanceSetting::ZONE)->toDateTimeString();

        $absence = $schedule->attendance === null ? $schedule->approvedAbsences->first() : null;

        return match (true) {
            ! $schedule->is_working => self::LABELS['off'],
            $schedule->attendance?->check_out_at !== null => self::LABELS['completed'],
            $schedule->attendance !== null => self::LABELS[$schedule->ends_at <= $now ? 'incomplete' : 'present'],
            $absence !== null => self::LABELS[$absence->category],
            $schedule->starts_at > $now => self::LABELS['upcoming'],
            $schedule->ends_at <= $now => self::LABELS['absent'],
            default => self::LABELS['waiting'],
        };
    }
}
