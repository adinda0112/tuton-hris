<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkLocation extends Model
{
    public const TYPES = ['office' => 'Kantor', 'warehouse' => 'Gudang', 'field' => 'Lapangan', 'other' => 'Lainnya'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'geofence_enabled' => 'boolean'];

    public function schedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }
}
