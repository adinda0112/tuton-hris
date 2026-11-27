<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BiometricEnrollment extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['enrolled_at' => 'datetime', 'revoked_at' => 'datetime']; }
    public function employee() { return $this->belongsTo(Employee::class); }
}
