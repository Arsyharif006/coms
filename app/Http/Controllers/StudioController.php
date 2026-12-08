<?php

namespace App\Http\Controllers;

use App\Models\Studio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudioController extends Controller
{
    public function index(Request $r)
    {
        $studios = Studio::withCount('seats')->when($r->search, fn($q) => $q->where('name', 'like', "%{$r->search}%"))->latest()->paginate(10)->withQueryString();
        return view('studios.index', compact('studios'));
    }
    public function create()
    {
        return view('studios.form', ['studio' => new Studio()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|unique:studios|max:50', 'studio_type' => 'required|in:Regular,VIP,IMAX,Premiere,Dolby', 'description' => 'nullable', 'status' => 'required|in:active,inactive', 'rows' => 'required|integer|min:1|max:20', 'seats_per_row' => 'required|integer|min:1|max:30']);
        DB::transaction(function () use ($d) {
            $s = Studio::create(['name' => $d['name'], 'studio_type' => $d['studio_type'], 'description' => $d['description'] ?? null, 'status' => $d['status'], 'capacity' => $d['rows'] * $d['seats_per_row']]);
            for ($i = 0; $i < $d['rows']; $i++) {
                $row = chr(65 + $i);
                for ($n = 1; $n <= $d['seats_per_row']; $n++) $s->seats()->create(['row' => $row, 'seat_number' => $n, 'seat_code' => $row . $n]);
            }
        });
        return redirect()->route('studios.index')->with('success', 'Studio + kursi berhasil dibuat');
    }
    public function show(Studio $studio)
    {
        $studio->load('seats');
        $grouped = $studio->seats->sortBy(['row', 'seat_number'])->groupBy('row');
        return view('studios.show', compact('studio', 'grouped'));
    }
    public function edit(Studio $studio)
    {
        return view('studios.form', compact('studio'));
    }
    public function update(Request $r, Studio $studio)
    {
        $d = $r->validate(['name' => 'required|max:50|unique:studios,name,' . $studio->id, 'studio_type' => 'required', 'description' => 'nullable', 'status' => 'required|in:active,inactive']);
        $studio->update($d);
        return redirect()->route('studios.index')->with('success', 'Studio diupdate');
    }
    public function destroy(Studio $studio)
    {
        $studio->seats()->delete();
        $studio->delete();
        return back()->with('success', 'Studio dihapus');
    }
}
