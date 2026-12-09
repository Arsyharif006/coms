<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MovieController extends Controller
{
    public function index(Request $r)
    {
        Movie::syncStatusesFromShowtimes();
        $movies = Movie::when($r->search, fn ($q) => $q->where('title', 'like', "%{$r->search}%")->orWhere('genre', 'like', "%{$r->search}%"))->when($r->status, fn ($q) => $q->where('status', $r->status))->latest()->paginate(12)->withQueryString();

        return view('movies.index', compact('movies'));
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
