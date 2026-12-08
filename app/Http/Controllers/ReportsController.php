<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\TicketSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportsController extends Controller
{
    public function index(Request $r)
    {
        $hasTicket = Schema::hasTable('ticket_sales');

        // Pendapatan 7 hari terakhir
        $revenueDaily = $hasTicket
            ? TicketSale::where('status', 'paid')
                ->whereDate('created_at', '>=', today()->subDays(6))
                ->selectRaw('DATE(created_at) as day, COUNT(*) as trx, SUM(total_amount) as revenue')
                ->groupBy('day')->orderBy('day')->get()
            : collect();

        // Film terlaris
        $topMovies = $hasTicket
            ? Movie::withCount(['showtimes' => fn($q) => $q->whereHas('sales', fn($s) => $s->where('status', 'paid'))])
                ->withSum(['showtimes' => fn($q) => $q->whereHas('sales', fn($s) => $s->where('status', 'paid'))], 'ticket_price')
                ->orderByDesc('showtimes_count')->take(5)->get()
            : collect();

        // Metode pembayaran bulan ini
        $paymentMethods = $hasTicket
            ? TicketSale::where('status', 'paid')->whereMonth('created_at', today()->month)
                ->groupBy('payment_method')
                ->selectRaw('payment_method, COUNT(*) as trx, SUM(total_amount) as revenue')
                ->orderByDesc('revenue')->get()
            : collect();

        $summary = [
            'today_revenue' => $hasTicket ? TicketSale::whereDate('created_at', today())->where('status', 'paid')->sum('total_amount') : 0,
            'today_trx' => $hasTicket ? TicketSale::whereDate('created_at', today())->where('status', 'paid')->count() : 0,
            'month_revenue' => $hasTicket ? TicketSale::whereMonth('created_at', today()->month)->whereYear('created_at', today()->year)->where('status', 'paid')->sum('total_amount') : 0,
            'month_trx' => $hasTicket ? TicketSale::whereMonth('created_at', today()->month)->whereYear('created_at', today()->year)->where('status', 'paid')->count() : 0,
            'avg_per_trx' => 0,
        ];
        $summary['avg_per_trx'] = $summary['month_trx'] ? round($summary['month_revenue'] / $summary['month_trx']) : 0;

        return view('reports.index', compact('revenueDaily', 'topMovies', 'paymentMethods', 'summary'));
    }
}
