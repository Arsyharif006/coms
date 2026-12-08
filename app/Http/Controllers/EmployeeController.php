<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $r)
    {
        $emps = Employee::with(['department', 'position', 'user'])->when($r->search, fn($q) => $q->where('full_name', 'like', "%{$r->search}%")->orWhere('employee_id_code', 'like', "%{$r->search}%"))->when($r->department_id, fn($q) => $q->where('department_id', $r->department_id))->when($r->employment_status, fn($q) => $q->where('employment_status', $r->employment_status))->latest()->paginate(10)->withQueryString();
        return view('employees.index', ['emps' => $emps, 'deps' => Department::all()]);
    }
    public function create()
    {
        return view('employees.form', ['emp' => new Employee(), 'deps' => Department::all(), 'poss' => Position::all(), 'users' => User::whereNull('employee_id')->get()]);
    }
    public function store(Request $r)
    {
        $d = $r->validate(['full_name' => 'required|max:100', 'department_id' => 'nullable|exists:departments,id', 'position_id' => 'nullable|exists:positions,id', 'contact_number' => 'nullable|max:20', 'join_date' => 'required|date', 'employment_status' => 'required|in:active,inactive,terminated', 'user_id' => 'nullable|exists:users,id']);
        DB::transaction(function () use ($d) {
            $num = Employee::max('id') + 1;
            $code = 'EMP-' . str_pad($num, 3, '0', STR_PAD_LEFT);
            while (Employee::where('employee_id_code', $code)->exists()) {
                $num++;
                $code = 'EMP-' . str_pad($num, 3, '0', STR_PAD_LEFT);
            }
            $e = Employee::create(array_merge($d, ['employee_id_code' => $code]));
            if (!empty($d['user_id'])) User::where('id', $d['user_id'])->update(['employee_id' => $e->id]);
        });
        return redirect()->route('employees.index')->with('success', 'Pegawai ditambahkan');
    }
    public function show(Employee $employee)
    {
        $employee->load(['department', 'position', 'user']);
        return view('employees.show', compact('employee'));
    }
    public function edit(Employee $employee)
    {
        $users = User::whereNull('employee_id')->orWhere('employee_id', $employee->id)->get();
        return view('employees.form', ['emp' => $employee, 'deps' => Department::all(), 'poss' => Position::all(), 'users' => $users]);
    }
    public function update(Request $r, Employee $employee)
    {
        $d = $r->validate(['full_name' => 'required|max:100', 'department_id' => 'nullable|exists:departments,id', 'position_id' => 'nullable|exists:positions,id', 'contact_number' => 'nullable|max:20', 'join_date' => 'required|date', 'employment_status' => 'required|in:active,inactive,terminated', 'user_id' => 'nullable|exists:users,id']);
        DB::transaction(function () use ($d, $employee) {
            $employee->update($d);
            User::where('employee_id', $employee->id)->where('id', '!=', $d['user_id'] ?? 0)->update(['employee_id' => null]);
            if (!empty($d['user_id'])) User::where('id', $d['user_id'])->update(['employee_id' => $employee->id]);
        });
        return redirect()->route('employees.index')->with('success', 'Pegawai diupdate');
    }
    public function destroy(Employee $employee)
    {
        if ($employee->user) return back()->with('error', 'Tidak bisa hapus: pegawai terhubung ke akun user');
        $employee->delete();
        return back()->with('success', 'Pegawai dihapus');
    }
}
