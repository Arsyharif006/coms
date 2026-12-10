<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Showtime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class MovieController extends Controller
{
    public function index(Request $r)
    {
        // Sinkron status dibatasi frekuensi (dipakai bersama dengan halaman publik) agar halaman ini ringan
        Cache::remember('movies_status_synced_'.today()->toDateString(), 300, function () {
            Movie::syncStatusesFromShowtimes();

            return true;
        });

        // Satu query: tayang terdekat per film → dasar label Now Showing / Coming Soon
        // (dibatasi frekuensi agar halaman tidak menunggu query mahal di server DB jarak jauh)
        $todayString = today()->toDateString();
        $firstShowDates = Cache::remember('movies_first_show_dates_'.$todayString, 300, function () use ($todayString) {
            return Showtime::query()
                ->selectRaw('movie_id, MIN(DATE(showtime_date)) as first_show')
                ->whereDate('showtime_date', '>=', $todayString)
                ->where('status', 'scheduled')
                ->groupBy('movie_id')
                ->pluck('first_show', 'movie_id');
        });

        /** @var array<int, string> $todayIds film yang tayang hari ini (Now Showing) */
        $todayIds = $firstShowDates->filter(fn ($date) => $date === $todayString)->keys()->values()->all();
        /** @var array<int, string> $futureIds film yang tayang besok atau lusa (Coming Soon) */
        $futureIds = $firstShowDates->filter(fn ($date) => $date > $todayString)->keys()->values()->all();

        // Urutkan: Now Showing paling depan, lalu Coming Soon, lalu sisanya
        $sortCases = [];
        $sortBindings = [];

        if ($todayIds !== []) {
            $sortCases[] = 'WHEN id IN ('.implode(',', array_fill(0, count($todayIds), '?')).') THEN 0';
            $sortBindings = array_merge($sortBindings, $todayIds);
        }

        if ($futureIds !== []) {
            $sortCases[] = 'WHEN id IN ('.implode(',', array_fill(0, count($futureIds), '?')).') THEN 1';
            $sortBindings = array_merge($sortBindings, $futureIds);
        }

        $movies = Movie::query()
            ->when($r->search, fn ($q) => $q->where('title', 'like', "%{$r->search}%")->orWhere('genre', 'like', "%{$r->search}%"))
            ->when($r->status === 'now_showing', fn ($q) => $q->whereIn('id', $todayIds))
            ->when($r->status === 'coming_soon', fn ($q) => $q->whereIn('id', array_values(array_diff($futureIds, $todayIds))))
            ->when($r->status === 'ended', fn ($q) => $q->whereNotIn('id', array_merge($todayIds, $futureIds)))
            ->orderByRaw('CASE '.implode(' ', $sortCases).' ELSE 2 END', $sortBindings)
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('movies.index', compact('movies', 'todayIds', 'futureIds'));
    }

    public function create()
    {
        return view('movies.form', ['movie' => new Movie]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['title' => 'required|max:255', 'genre' => 'required|max:100', 'duration' => 'required|integer|min:1|max:500', 'age_rating' => 'required|in:SU,7+,13+,16+,18+', 'director' => 'nullable|max:100', 'release_date' => 'nullable|date', 'status' => 'required|in:coming_soon,now_showing,ended', 'synopsis' => 'nullable', 'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']);
        if ($r->hasFile('poster')) {
            $d['poster'] = $r->file('poster')->store('posters', 'public');
        }
        Movie::create($d);

        return redirect()->route('movies.index')->with('success', 'Film ditambahkan');
    }

    public function show(Movie $movie)
    {
        return view('movies.show', compact('movie'));
    }

    public function edit(Movie $movie)
    {
        return view('movies.form', compact('movie'));
    }

    public function update(Request $r, Movie $movie)
    {
        $d = $r->validate(['title' => 'required|max:255', 'genre' => 'required|max:100', 'duration' => 'required|integer|min:1|max:500', 'age_rating' => 'required|in:SU,7+,13+,16+,18+', 'director' => 'nullable|max:100', 'release_date' => 'nullable|date', 'status' => 'required|in:coming_soon,now_showing,ended', 'synopsis' => 'nullable', 'poster' => 'nullable|image|max:2048']);
        if ($r->hasFile('poster')) {
            if ($movie->poster) {
                Storage::disk('public')->delete($movie->poster);
            }
            $d['poster'] = $r->file('poster')->store('posters', 'public');
        }
        $movie->update($d);

        return redirect()->route('movies.index')->with('success', 'Film diupdate');
    }

    public function destroy(Movie $movie)
    {
        if ($movie->poster) {
            Storage::disk('public')->delete($movie->poster);
        }
        $movie->delete();

        return back()->with('success', 'Film dihapus');
    }
}
