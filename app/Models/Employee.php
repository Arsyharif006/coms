<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = ['employee_id_code', 'full_name', 'department_id', 'position_id', 'contact_number', 'join_date', 'employment_status'];
    protected $casts = ['join_date' => 'date'];
    public function department()
    {
        return $this->belongsTo(Department::class);
    }
    public function position()
    {
        return $this->belongsTo(Position::class);
    }
    public function user()
    {
        return $this->hasOne(User::class);
    }
}
