<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KioskDevice extends Model {
    protected $guarded = ['id'];
    protected $hidden = ['credential_hash'];
    protected function casts(): array { return ['is_active'=>'boolean','last_seen_at'=>'datetime','revoked_at'=>'datetime','credential_version'=>'integer']; }
    public function location() { return $this->belongsTo(WorkLocation::class, 'work_location_id'); }
}
