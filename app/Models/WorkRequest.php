<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class WorkRequest extends Model {
    protected $guarded = ['id'];
    protected $hidden = ['attachment'];
    public function employee() { return $this->belongsTo(Employee::class); }
    public function type() { return $this->belongsTo(WorkRequestType::class, 'work_request_type_id'); }
    public function schedules() { return $this->belongsToMany(WorkSchedule::class, 'work_request_schedules')->withPivot('snapshot'); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
}