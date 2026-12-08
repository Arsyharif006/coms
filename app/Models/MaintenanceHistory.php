<?php namespace App\Models; use Illuminate\Database\Eloquent\Model; use Illuminate\Support\Facades\Storage;
class MaintenanceHistory extends Model {
 protected $table='maintenance_history';
 protected $fillable=['asset_id','report_id','task_id','technician_employee_id','action_by','action_date','action_description','result_condition','result_status','attachment'];
 protected $casts=['action_date'=>'date'];
 public function asset(){return $this->belongsTo(Asset::class);}
 public function report(){return $this->belongsTo(MaintenanceReport::class,'report_id');}
 public function task(){return $this->belongsTo(MaintenanceTask::class,'task_id');}
 public function technician(){return $this->belongsTo(Employee::class,'technician_employee_id');}
 public function actor(){return $this->belongsTo(User::class,'action_by');}
 public function getAttachmentUrlAttribute(){return $this->attachment?Storage::url($this->attachment):null;}
}