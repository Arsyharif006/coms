<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seat extends Model
{
    protected $fillable = ['studio_id', 'row', 'seat_number', 'seat_code', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }
     public function ticketDetails(){return $this->hasMany(TicketDetail::class);}
}
