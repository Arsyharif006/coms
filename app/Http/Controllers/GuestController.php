<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\TicketDetail;
use App\Models\TicketSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class GuestController extends Controller
{
    /**
     * Sajikan file poster langsung dari storage tanpa perlu symlink public/storage
     * (dipakai sebagai jalur cadangan bila /storage/... tidak terlayani di production).
     */
    public function poster(int $id)
    {
        $path = storage_path('app/public/posters/'.$id.'.jpg');
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Cache-Control' => 'public, max-age=604800']);
    }

    /**
     * Beranda publik: daftar film (now showing + coming soon).
     */
    public function home()
    {
        Cache::remember('movies_status_synced_'.today()->toDateString(), 300, function () {
            Movie::syncStatusesFromShowtimes();

            return true;
        });

        $movies = $this->movieQuery()->get()
            ->filter(fn ($m) => $m->status === 'coming_soon' || $m->showtimes->count() > 0)
            ->sort(function ($a, $b) {
                return [$a->status === 'now_showing' ? 0 : 1, $a->title]
                    <=> [$b->status === 'now_showing' ? 0 : 1, $b->title];
            })
            ->values();

        $studios = Studio::where('status', 'active')
            ->withCount('activeSeats')
            ->orderBy('name')
            ->get();

        /** @var array<int, int> $todayShowingIds ID film sedang tayang yang punya jadwal hari ini */
        $todayShowingIds = $movies->where('status', 'now_showing')
            ->filter(fn ($m) => $m->showtimes->contains(
                fn ($s) => $s->showtime_date->isToday() && $s->status === 'scheduled'
            ))
            ->pluck('id')
            ->all();

        $nowShowing = $movies->where('status', 'now_showing')
            ->sortBy(fn ($m) => sprintf('%d|%s', in_array($m->id, $todayShowingIds) ? 0 : 1, $m->title))
            ->values();

        return view('guest.home', [
            'nowShowing' => $nowShowing,
            'comingSoon' => $movies->where('status', 'coming_soon')->values(),
            'studios' => $studios,
            'todayShowingIds' => $todayShowingIds,
        ]);
    }

    /**
     * Detail film publik: info lengkap + jadwal tayang.
     */
    public function movie(Movie $movie)
    {
        $showtimes = $movie->showtimes()
            ->with(['studio' => fn ($q) => $q->withCount('activeSeats')])
            ->withCount('details')
            ->notExpired()
            ->where('status', 'scheduled')
            ->orderBy('showtime_date')
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn ($s) => $s->showtime_date->format('Y-m-d'));

        return view('guest.movie', [
            'movie' => $movie,
            'showtimes' => $showtimes,
        ]);
    }

    /**
     * Cek tiket: lacak transaksi pakai no. struk + tampilkan peta kursi studio.
     */
    public function index(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        $sale = null;
        $notFound = false;
        $expired = false;
        $seatGroups = collect();
        $soldCodes = [];
        $myCodes = [];

        if ($code !== '') {
            $sale = TicketSale::with(['showtime.movie', 'showtime.studio', 'details.seat'])
                ->where('transaction_code', strtoupper($code))
                ->first();

            if ($sale === null) {
                $notFound = true;
            } elseif ($sale->showtime && $sale->showtime->isExpired()) {
                // Jadwal tayang sudah lewat: tiket kedaluwarsa, tidak bisa dicek lagi
                $expired = true;
            } elseif ($sale->showtime) {
                // Peta kursi studio pada jadwal transaksi ini
                $seatGroups = Seat::where('studio_id', $sale->showtime->studio_id)
                    ->orderBy('row')
                    ->orderBy('seat_number')
                    ->get()
                    ->groupBy('row');

                $soldCodes = TicketDetail::with('seat')
                    ->where('showtime_id', $sale->showtime_id)
                    ->get()
                    ->pluck('seat.seat_code')
                    ->filter()
                    ->values()
                    ->all();

                $myCodes = $sale->seats_snapshot ?? [];
            }
        }

        $studios = Studio::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'studio_type', 'capacity']);

        Cache::remember('movies_status_synced_'.today()->toDateString(), 300, function () {
            Movie::syncStatusesFromShowtimes();

            return true;
        });

        $todayMovieIds = Showtime::whereDate('showtime_date', today())
            ->where('status', 'scheduled')
            ->distinct()
            ->pluck('movie_id');

        $todayMovies = $todayMovieIds->isNotEmpty()
            ? Movie::whereIn('id', $todayMovieIds)->where('status', 'now_showing')->orderBy('title')->get(['id', 'title', 'genre', 'age_rating', 'poster'])
            : collect();

        $extraMovies = $todayMovies->count() < 6
            ? Movie::where('status', 'now_showing')
                ->whereNotIn('id', $todayMovies->pluck('id'))
                ->orderBy('title')
                ->take(6 - $todayMovies->count())
                ->get(['id', 'title', 'genre', 'age_rating', 'poster'])
            : collect();

        $nowShowingMovies = $todayMovies->concat($extraMovies)
            ->take(6)
            ->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->title,
                'genre' => $m->genre,
                'age_rating' => $m->age_rating,
                'poster_url' => $m->poster ? $m->poster_url : null,
            ])
            ->values();

        return view('guest.index', [
            'code' => $code,
            'sale' => $sale,
            'notFound' => $notFound,
            'expired' => $expired,
            'now' => now(),
            'seatGroups' => $seatGroups,
            'soldCodes' => $soldCodes,
            'myCodes' => $myCodes,
            'studios' => $studios,
            'nowShowingMovies' => $nowShowingMovies,
        ]);
    }

    private function movieQuery()
    {
        return Movie::whereIn('status', ['now_showing', 'coming_soon'])
            ->with(['showtimes' => function ($q) {
                $q->with('studio')
                    ->notExpired()
                    ->where('status', 'scheduled')
                    ->orderBy('showtime_date')
                    ->orderBy('start_time');
            }]);
    }
}
