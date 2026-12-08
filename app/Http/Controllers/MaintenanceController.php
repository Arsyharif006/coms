<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaintenanceController extends Controller
{
    public function index(Request $r)
    {
        $reports = MaintenanceReport::with(['asset.category', 'reporter', 'activeTask.employee'])
            ->when($r->search, fn($q) => $q->where(fn($x) => $x->where('report_code', 'like', "%{$r->search}%")->orWhereHas('asset', fn($a) => $a->where('asset_name', 'like', "%{$r->search}%"))))
            ->when($r->status, fn($q) => $q->where('status', $r->status))
            ->when($r->priority, fn($q) => $q->where('priority', $r->priority))
            ->latest('report_date')->latest()->paginate(10)->withQueryString();

        $stats = [
            'pending' => MaintenanceReport::where('status', 'pending')->count(),
            'in_progress' => MaintenanceReport::whereIn('status', ['assigned', 'in_progress'])->count(),
            'completed' => MaintenanceReport::where('status', 'completed')->count(),
            'critical' => MaintenanceReport::where('priority', 'critical')->whereIn('status', ['pending', 'assigned', 'in_progress'])->count(),
        ];

        return view('maintenance.index', compact('reports', 'stats'));
    }

    public function create()
    {
        return view('maintenance.form', [
            'report' => new MaintenanceReport(),
            'assets' => Asset::orderBy('asset_name')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'asset_id' => 'required|exists:assets,id',
            'report_date' => 'required|date',
            'problem_description' => 'required|string',
            'priority' => 'required|in:low,medium,high,critical',
        ]);

        do {
            $code = 'MT-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        } while (MaintenanceReport::where('report_code', $code)->exists());

        $d['report_code'] = $code;
        $d['reported_by'] = auth()->id();

        MaintenanceReport::create($d);

        return redirect()->route('maintenance.index')->with('success', "Laporan {$code} berhasil dibuat.");
    }

    public function show(MaintenanceReport $maintenance)
    {
        $maintenance->load([
            'asset.category', 'reporter',
            'tasks.employee', 'tasks.assigner',
            'histories.technician', 'histories.actor',
        ]);

        return view('maintenance.show', [
            'report' => $maintenance,
            'employees' => Employee::orderBy('full_name')->get(),
        ]);
    }

    public function assignTask(Request $r, MaintenanceReport $maintenance)
    {
        $d = $r->validate([
            'assigned_employee_id' => 'required|exists:employees,id',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        if (in_array($maintenance->status, ['completed', 'cancelled'])) {
            return back()->with('error', 'Laporan sudah ditutup, tidak bisa ditugaskan.');
        }

        DB::transaction(function () use ($r, $maintenance, $d) {
            do {
                $code = 'TK-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            } while (MaintenanceTask::where('task_code', $code)->exists());

            MaintenanceTask::create([
                'task_code' => $code,
                'report_id' => $maintenance->id,
                'assigned_employee_id' => $d['assigned_employee_id'],
                'assigned_by' => auth()->id(),
                'assigned_date' => today(),
                'due_date' => $d['due_date'] ?? null,
                'priority' => $maintenance->priority,
                'notes' => $d['notes'] ?? null,
                'task_status' => 'pending',
            ]);

            $maintenance->update(['status' => 'assigned']);
        });

        return back()->with('success', 'Tugas perawatan berhasil ditugaskan.');
    }

    public function updateTaskStatus(Request $r, MaintenanceTask $task)
    {
        $d = $r->validate([
            'task_status' => 'required|in:in_progress,completed,cancelled',
            'notes' => 'nullable|string',
            'result_condition' => 'required_if:task_status,completed|nullable|in:good,fair,poor,damaged',
            'result_status' => 'required_if:task_status,completed|nullable|in:available,in_use,under_maintenance,broken',
        ]);

        if (!in_array($task->task_status, ['pending', 'in_progress'])) {
            return back()->with('error', 'Tugas sudah selesai atau dibatalkan.');
        }

        $report = $task->report;

        DB::transaction(function () use ($task, $report, $d) {
            $update = ['task_status' => $d['task_status']];
            if (!empty($d['notes'])) $update['notes'] = trim(($task->notes ? $task->notes . "\n" : '') . $d['notes']);

            if ($d['task_status'] === 'in_progress') {
                $update['started_at'] = $task->started_at ?? now();
            }

            if ($d['task_status'] === 'completed') {
                $update['completed_at'] = now();

                MaintenanceHistory::create([
                    'asset_id' => $report->asset_id,
                    'report_id' => $report->id,
                    'task_id' => $task->id,
                    'technician_employee_id' => $task->assigned_employee_id,
                    'action_by' => auth()->id(),
                    'action_date' => today(),
                    'action_description' => $d['notes'] ?: 'Perawatan selesai dikerjakan (tugas ' . $task->task_code . ').',
                    'result_condition' => $d['result_condition'],
                    'result_status' => $d['result_status'],
                ]);

                $report->asset->update([
                    'condition' => $d['result_condition'],
                    'status' => $d['result_status'],
                ]);
            }

            $task->update($update);

            // Perbarui status laporan induk
            $stillOpen = $report->tasks()->whereIn('task_status', ['pending', 'in_progress'])->exists();
            if (!$stillOpen) {
                $report->update(['status' => $d['task_status'] === 'cancelled' && $report->status !== 'completed' ? 'cancelled' : 'completed']);
            } elseif ($d['task_status'] === 'in_progress') {
                $report->update(['status' => 'in_progress']);
            }
        });

        $msg = match ($d['task_status']) {
            'in_progress' => 'Tugas dimulai.',
            'completed' => 'Tugas selesai & kondisi aset diperbarui.',
            'cancelled' => 'Tugas dibatalkan.',
        };

        return back()->with('success', $msg);
    }
}
