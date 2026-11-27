<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkShift extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'is_overnight' => 'boolean'];

    public function schedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }
}
