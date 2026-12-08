<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\InventoryItem;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceTask;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\TicketSale;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $role = $user->getPrimaryRoleName();

        $data = match ($role) {
            'admin' => $this->adminData($user),
            'supervisor' => $this->supervisorData($user),
            'ticketing_staff' => $this->ticketingData($user),
            'maintenance_staff' => $this->maintenanceData($user),
            'inventory_staff' => $this->inventoryData($user),
            default => $this->staffData($user),
        };

        $data['role'] = $role;
        $data['roleLabel'] = $user->roles->first()->display_name ?? ucfirst($role);

        return view('dashboard.index', $data);
    }

    private function adminData($user): array
    {
        return [
            'view' => 'admin',
            'stats' => [
                ['Total Users', User::count(), 'users', 'gold'],
                ['Employees', Employee::count(), 'user-check', 'infox'],
                ['Movies', Movie::count(), 'film', 'gold'],
                ['Studios', Studio::count(), 'projector', 'successx'],
                ['Seats', Seat::count(), 'armchair', 'warningx'],
                ['Departments', \App\Models\Department::count(), 'building-2', 'infox'],
            ],
            'today_revenue' => TicketSale::whereDate('created_at', today())->where('status', 'paid')->sum('total_amount'),
            'today_trx' => TicketSale::whereDate('created_at', today())->where('status', 'paid')->count(),
            'active_showtimes' => Showtime::whereDate('showtime_date', '>=', today())->where('status', 'scheduled')->count(),
            'pending_maintenance' => MaintenanceReport::whereIn('status', ['pending', 'assigned', 'in_progress'])->count(),
            'low_stock' => InventoryItem::whereColumn('current_stock', '<=', 'minimum_stock')->count(),
            'latest_sales' => TicketSale::with(['showtime.movie', 'user'])->latest()->take(5)->get(),
        ];
    }

    private function supervisorData($user): array
    {
        return [
            'view' => 'supervisor',
            'today_revenue' => TicketSale::whereDate('created_at', today())->where('status', 'paid')->sum('total_amount'),
            'today_trx' => TicketSale::whereDate('created_at', today())->where('status', 'paid')->count(),
            'month_revenue' => TicketSale::whereMonth('created_at', today()->month)->whereYear('created_at', today()->year)->where('status', 'paid')->sum('total_amount'),
            'active_showtimes' => Showtime::whereDate('showtime_date', '>=', today())->where('status', 'scheduled')->count(),
            'now_showing' => Movie::where('status', 'now_showing')->count(),
            'open_maintenance' => MaintenanceReport::whereIn('status', ['pending', 'assigned', 'in_progress'])->count(),
            'critical_maintenance' => MaintenanceReport::where('priority', 'critical')->whereIn('status', ['pending', 'assigned', 'in_progress'])->count(),
            'problem_assets' => Asset::whereIn('status', ['under_maintenance', 'broken'])->count(),
            'latest_sales' => TicketSale::with(['showtime.movie', 'user'])->latest()->take(5)->get(),
        ];
    }

    private function ticketingData($user): array
    {
        return [
            'view' => 'ticketing',
            'today_revenue' => TicketSale::whereDate('created_at', today())->where('status', 'paid')->sum('total_amount'),
            'today_trx' => TicketSale::whereDate('created_at', today())->where('status', 'paid')->count(),
            'today_seats' => TicketSale::whereDate('created_at', today())->where('status', 'paid')->sum('total_seats'),
            'now_showing' => Movie::where('status', 'now_showing')->orderBy('title')->get(),
            'today_showtimes' => Showtime::with(['movie', 'studio'])
                ->whereDate('showtime_date', today())
                ->where('status', 'scheduled')
                ->orderBy('start_time')
                ->get(),
            'latest_sales' => TicketSale::with(['showtime.movie', 'user'])->whereDate('created_at', today())->latest()->take(6)->get(),
        ];
    }

    private function maintenanceData($user): array
    {
        $employeeId = $user->employee_id;

        return [
            'view' => 'maintenance',
            'stats' => [
                ['Menunggu', MaintenanceReport::where('status', 'pending')->count(), 'inbox', 'warningx'],
                ['Ditugaskan', MaintenanceReport::whereIn('status', ['assigned', 'in_progress'])->count(), 'clipboard-list', 'infox'],
                ['Selesai', MaintenanceReport::where('status', 'completed')->count(), 'check-circle', 'successx'],
                ['Aset Bermasalah', Asset::whereIn('status', ['under_maintenance', 'broken'])->count(), 'alert-triangle', 'dangerx'],
            ],
            'my_tasks' => MaintenanceTask::with(['report.asset', 'report'])
                ->when($employeeId, fn($q) => $q->where('assigned_employee_id', $employeeId))
                ->whereIn('task_status', ['pending', 'in_progress'])
                ->orderBy('assigned_date')
                ->get(),
            'open_reports' => MaintenanceReport::with(['asset.category', 'reporter'])
                ->whereIn('status', ['pending', 'assigned', 'in_progress'])
                ->latest('report_date')->take(6)->get(),
            'recent_history' => \App\Models\MaintenanceHistory::with(['asset', 'technician'])
                ->latest()->take(5)->get(),
        ];
    }

    private function inventoryData($user): array
    {
        return [
            'view' => 'inventory',
            'stats' => [
                ['Total Item', InventoryItem::count(), 'boxes', 'gold'],
                ['Stok Menipis', InventoryItem::whereColumn('current_stock', '<=', 'minimum_stock')->count(), 'alert-triangle', 'dangerx'],
                ['Kategori', \App\Models\InventoryCategory::count(), 'tags', 'infox'],
                ['Transaksi', \App\Models\StockTransaction::count(), 'arrow-left-right', 'successx'],
            ],
            'low_stock_items' => InventoryItem::with('category')
                ->whereColumn('current_stock', '<=', 'minimum_stock')
                ->orderBy('current_stock')
                ->take(8)->get(),
            'latest_transactions' => \App\Models\StockTransaction::with(['item', 'creator'])
                ->latest()->take(6)->get(),
        ];
    }

    /**
     * Pengguna tanpa role: tampilkan panduan singkat, bukan data admin.
     */
    private function staffData($user): array
    {
        return [
            'view' => 'staff',
        ];
    }
}
