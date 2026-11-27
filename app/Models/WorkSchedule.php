<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WorkSchedule extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_working' => 'boolean', 'shift_snapshot' => 'array'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(WorkScheduleRevision::class);
    }
    public function approvedAbsences()
    {
        return $this->belongsToMany(WorkRequest::class, 'work_request_schedules')
            ->where('status', 'approved')->where('category', '!=', 'overtime');
    }
}
