<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkScheduleRevision extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['previous_assignment' => 'array', 'created_at' => 'datetime'];
}
