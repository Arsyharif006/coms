<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Studio extends Model
{
    use SoftDeletes;
    protected $fillable = ['name', 'studio_type', 'capacity', 'description', 'status'];
    public function seats()
    {
        return $this->hasMany(Seat::class);
    }
    public function activeSeats()
    {
        return $this->hasMany(Seat::class)->where('is_active', true);
    }
    public function showtimes(){return $this->hasMany(Showtime::class);}
}
