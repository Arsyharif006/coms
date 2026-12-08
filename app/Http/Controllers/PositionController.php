<?php

namespace App\Http\Controllers;

use App\Models\Position;
use App\Models\Department;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function index(Request $r)
    {
        $poss = Position::with(['department'])->withCount('employees')->when($r->search, fn($q) => $q->where('name', 'like', "%{$r->search}%"))->paginate(10);
        return view('positions.index', compact('poss'));
    }
    public function create()
    {
        return view('positions.form', ['pos' => new Position(), 'deps' => Department::all()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|unique:positions|max:50', 'department_id' => 'nullable|exists:departments,id']);
        Position::create($d);
        return redirect()->route('positions.index')->with('success', 'Jabatan dibuat');
    }
    public function edit(Position $position)
    {
        return view('positions.form', ['pos' => $position, 'deps' => Department::all()]);
    }
    public function update(Request $r, Position $position)
    {
        $d = $r->validate(['name' => 'required|max:50|unique:positions,name,' . $position->id, 'department_id' => 'nullable|exists:departments,id']);
        $position->update($d);
        return redirect()->route('positions.index')->with('success', 'Jabatan diupdate');
    }
    public function destroy(Position $position)
    {
        if ($position->employees()->exists()) return back()->with('error', 'Tidak bisa hapus: masih ada pegawai');
        $position->delete();
        return back()->with('success', 'Jabatan dihapus');
    }
}
