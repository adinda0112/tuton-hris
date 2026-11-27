<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['actor_id', 'activity', 'target_type', 'target_id', 'occurred_at'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(User $actor, string $activity, Model $target): void
    {
        self::create([
            'actor_id' => $actor->id,
            'activity' => $activity,
            'target_type' => Str::snake(class_basename($target)),
            'target_id' => $target->getKey(),
            'occurred_at' => now(),
        ]);
    }
}
