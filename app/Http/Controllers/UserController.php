<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $r)
    {
        $users = User::with(['roles', 'employee'])->when($r->search, fn($q) => $q->where('name', 'like', "%{$r->search}%")->orWhere('email', 'like', "%{$r->search}%"))->latest()->paginate(10)->withQueryString();
        return view('users.index', compact('users'));
    }
    public function create()
    {
        return view('users.form', ['user' => new User(), 'roles' => Role::all(), 'employees' => Employee::whereDoesntHave('user')->get()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|max:100', 'email' => 'required|email|unique:users', 'password' => 'required|min:6|confirmed', 'role_ids' => 'required|array', 'role_ids.*' => 'exists:roles,id', 'employee_id' => 'nullable|exists:employees,id', 'is_active' => 'boolean']);
        DB::transaction(function () use ($d, $r) {
            $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'password' => Hash::make($d['password']), 'employee_id' => $d['employee_id'] ?? null, 'is_active' => $r->has('is_active')]);
            $u->roles()->sync($d['role_ids']);
        });
        return redirect()->route('users.index')->with('success', 'User berhasil dibuat');
    }
    public function edit(User $user)
    {
        $employees = Employee::whereDoesntHave('user')->orWhere('id', $user->employee_id)->get();
        return view('users.form', ['user' => $user, 'roles' => Role::all(), 'employees' => $employees]);
    }
    public function update(Request $r, User $user)
    {
        $d = $r->validate(['name' => 'required|max:100', 'email' => 'required|email|unique:users,email,' . $user->id, 'password' => 'nullable|min:6|confirmed', 'role_ids' => 'required|array', 'employee_id' => 'nullable|exists:employees,id']);
        $user->name = $d['name'];
        $user->email = $d['email'];
        $user->employee_id = $d['employee_id'] ?? null;
        if (!empty($d['password'])) $user->password = Hash::make($d['password']);
        $user->is_active = $r->has('is_active');
        $user->save();
        $user->roles()->sync($d['role_ids']);
        return redirect()->route('users.index')->with('success', 'User diupdate');
    }
    public function destroy(User $user)
    {
        if ($user->id == auth()->id()) return back()->with('error', 'Tidak bisa hapus akun sendiri');
        $user->roles()->detach();
        $user->delete();
        return back()->with('success', 'User dihapus');
    }
    public function toggleActive(User $user)
    {
        if ($user->id == auth()->id()) return back()->with('error', 'Tidak bisa nonaktifkan diri sendiri');
        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', 'Status user diubah');
    }
}
