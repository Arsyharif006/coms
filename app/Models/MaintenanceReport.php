<?php namespace App\Models; use Illuminate\Database\Eloquent\Model; use Illuminate\Support\Facades\Storage;
class MaintenanceReport extends Model {
 protected $fillable=['report_code','asset_id','reported_by','report_date','problem_description','attachment','priority','status'];
 protected $casts=['report_date'=>'date'];
 public function asset(){return $this->belongsTo(Asset::class);}
 public function reporter(){return $this->belongsTo(User::class,'reported_by');}
 public function tasks(){return $this->hasMany(MaintenanceTask::class,'report_id');}
 public function histories(){return $this->hasMany(MaintenanceHistory::class,'report_id');}
 public function activeTask(){return $this->hasOne(MaintenanceTask::class,'report_id')->whereIn('task_status',['pending','in_progress']);} 
 public function getAttachmentUrlAttribute(){return $this->attachment?Storage::url($this->attachment):null;}
}