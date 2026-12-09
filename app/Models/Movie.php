<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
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

    /**
     * Sinkronkan status film secara otomatis berdasarkan jadwal tayang (showtimes):
     * - Sedang dalam rentang jadwal hari ini -> now_showing
     * - Semua jadwal masih di masa depan -> coming_soon
     * - Semua jadwal sudah lewat -> ended
     */
    public static function syncStatusesFromShowtimes(): void
    {
        $today = today()->toDateString();
        $ranges = DB::table('showtimes')
            ->where('status', 'scheduled')
            ->select('movie_id', DB::raw('MIN(DATE(showtime_date)) as min_date'), DB::raw('MAX(DATE(showtime_date)) as max_date'))
            ->groupBy('movie_id')
            ->get();

        $nowShowingIds = [];
        $comingSoonIds = [];
        $endedIds = [];

        foreach ($ranges as $r) {
            if ($r->min_date <= $today && $r->max_date >= $today) {
                $nowShowingIds[] = $r->movie_id;
            } elseif ($r->min_date > $today) {
                $comingSoonIds[] = $r->movie_id;
            } elseif ($r->max_date < $today) {
                $endedIds[] = $r->movie_id;
            }
        }

        if (!empty($nowShowingIds)) {
            static::whereIn('id', $nowShowingIds)->where('status', '!=', 'now_showing')->update(['status' => 'now_showing']);
        }
        if (!empty($comingSoonIds)) {
            static::whereIn('id', $comingSoonIds)->where('status', '!=', 'coming_soon')->update(['status' => 'coming_soon']);
        }
        if (!empty($endedIds)) {
            static::whereIn('id', $endedIds)->where('status', '!=', 'ended')->update(['status' => 'ended']);
        }
    }
}
