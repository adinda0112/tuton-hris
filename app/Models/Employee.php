<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    protected $fillable = ['name', 'employee_number', 'position_id', 'hired_on', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'hired_on' => 'date'];
    }

    public function account(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
