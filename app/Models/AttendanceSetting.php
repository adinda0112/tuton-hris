<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSetting extends Model
{
    public const ZONE = 'Asia/Jakarta';

    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $guarded = ['id', 'timezone'];

    protected $casts = ['working_days' => 'array', 'attendance_methods' => 'array', 'location_validation' => 'boolean'];

    public function defaultShift(): BelongsTo
    {
        return $this->belongsTo(WorkShift::class, 'default_shift_id');
    }
}
