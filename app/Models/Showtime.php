<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Showtime extends Model
{
    protected $fillable = ['movie_id', 'studio_id', 'showtime_date', 'start_time', 'end_time', 'ticket_price', 'status'];
    protected $casts = ['showtime_date' => 'date', 'ticket_price' => 'decimal:2'];
    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }
    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }
    public function sales()
    {
        return $this->hasMany(TicketSale::class);
    }
    public function details()
    {
        return $this->hasMany(TicketDetail::class);
    }
    public function getSoldCountAttribute()
    {
        return $this->details()->count();
    }
    public function getTimeRangeAttribute()
    {
        return substr($this->start_time, 0, 5) . ' - ' . substr($this->end_time, 0, 5);
    }

    /**
     * Waktu berakhir tayang (showtime_date + end_time) dalam zona waktu aplikasi.
     */
    public function getEndsAtAttribute()
    {
        return \Carbon\Carbon::parse($this->showtime_date->toDateString() . ' ' . $this->end_time);
    }

    /**
     * Tiket/jadwal kedaluwarsa: film sudah selesai ditayangkan (lewat end_time).
     */
    public function isExpired(): bool
    {
        return now()->greaterThanOrEqualTo($this->ends_at);
    }

    /**
     * Scope jadwal yang masih berlaku (belum lewat end_time).
     */
    public function scopeNotExpired($query)
    {
        $now = now();
        return $query->where(function ($q) use ($now) {
            $q->whereDate('showtime_date', '>', $now->toDateString())
                ->orWhere(function ($q2) use ($now) {
                    $q2->whereDate('showtime_date', $now->toDateString())
                        ->where('end_time', '>', $now->format('H:i:s'));
                });
        });
    }
}
