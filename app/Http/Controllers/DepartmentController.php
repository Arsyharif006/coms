<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $r)
    {
        $deps = Department::withCount(['employees', 'positions'])->when($r->search, fn($q) => $q->where('name', 'like', "%{$r->search}%"))->paginate(10);
        return view('departments.index', compact('deps'));
    }
    public function create()
    {
        return view('departments.form', ['dep' => new Department()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|unique:departments|max:50', 'description' => 'nullable']);
        Department::create($d);
        return redirect()->route('departments.index')->with('success', 'Departemen dibuat');
    }
    public function edit(Department $department)
    {
        return view('departments.form', ['dep' => $department]);
    }
    public function update(Request $r, Department $department)
    {
        $d = $r->validate(['name' => 'required|max:50|unique:departments,name,' . $department->id, 'description' => 'nullable']);
        $department->update($d);
        return redirect()->route('departments.index')->with('success', 'Departemen diupdate');
    }
    public function destroy(Department $department)
    {
        if ($department->employees()->exists() || $department->positions()->exists()) return back()->with('error', 'Tidak bisa hapus: masih ada pegawai/jabatan terkait');
        $department->delete();
        return back()->with('success', 'Departemen dihapus');
    }
}
