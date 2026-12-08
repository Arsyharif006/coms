<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Movie extends Model
{
    use SoftDeletes;
    protected $fillable = ['title', 'synopsis', 'genre', 'duration', 'age_rating', 'director', 'release_date', 'poster', 'status'];
    protected $casts = ['release_date' => 'date'];
    public function getPosterUrlAttribute()
    {
        if (!$this->poster) {
            return 'https://via.placeholder.com/300x450/17171B/D4AF65?text=' . urlencode($this->title);
        }

        if (str_starts_with($this->poster, 'http://') || str_starts_with($this->poster, 'https://')) {
            return $this->poster;
        }

        return Storage::url($this->poster);
    }
    public function getStatusLabelAttribute()
    {
        return ['coming_soon' => 'Coming Soon', 'now_showing' => 'Now Showing', 'ended' => 'Ended'][$this->status] ?? $this->status;
    }
    public function showtimes(){return $this->hasMany(Showtime::class);}
}
