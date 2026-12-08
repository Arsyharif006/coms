<?php namespace App\Models; use Illuminate\Database\Eloquent\Model;
class MaintenanceTask extends Model {
 protected $fillable=['task_code','report_id','assigned_employee_id','assigned_by','assigned_date','due_date','task_status','priority','notes','started_at','completed_at'];
 protected $casts=['assigned_date'=>'date','due_date'=>'date','started_at'=>'datetime','completed_at'=>'datetime'];
 public function report(){return $this->belongsTo(MaintenanceReport::class,'report_id');}
 public function employee(){return $this->belongsTo(Employee::class,'assigned_employee_id');}
 public function assigner(){return $this->belongsTo(User::class,'assigned_by');}
 public function histories(){return $this->hasMany(MaintenanceHistory::class,'task_id');}
}