@extends('layouts.app')
@section('title','Reports')
@section('breadcrumb','System / Reports')
@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Pendapatan Hari Ini</p><p class="text-2xl font-bold text-gold mt-1">Rp {{ number_format($summary['today_revenue'],0,',','.') }}</p><p class="text-xs text-muted mt-1">{{ $summary['today_trx'] }} transaksi</p></div>
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Pendapatan Bulan Ini</p><p class="text-2xl font-bold text-primarytext mt-1">Rp {{ number_format($summary['month_revenue'],0,',','.') }}</p><p class="text-xs text-muted mt-1">{{ $summary['month_trx'] }} transaksi</p></div>
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Rata-rata / Transaksi</p><p class="text-2xl font-bold text-primarytext mt-1">Rp {{ number_format($summary['avg_per_trx'],0,',','.') }}</p></div>
        <div class="lux-card p-5"><p class="text-xs uppercase tracking-widest text-muted">Periode</p><p class="text-2xl font-bold text-primarytext mt-1">{{ now()->format('d M Y') }}</p></div>
    </div>

    <div class="lux-card">
        <div class="p-5 border-b border-borderdark"><h4 class="font-semibold">Pendapatan 7 Hari Terakhir</h4></div>
        <div class="overflow-x-auto">
            <table class="w-full lux-table">
                <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Pendapatan</th></tr></thead>
                <tbody>
                @forelse($revenueDaily as $row)
                    <tr>
                        <td class="text-secondarytext">{{ \Carbon\Carbon::parse($row->day)->format('d M Y') }}</td>
                        <td>{{ $row->trx }}</td>
                        <td class="text-gold font-semibold">Rp {{ number_format($row->revenue ?? 0,0,',','.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-8 text-muted">Belum ada pendapatan dalam 7 hari terakhir.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="lux-card">
            <div class="p-5 border-b border-borderdark"><h4 class="font-semibold">Film Terlaris</h4></div>
            <div class="overflow-x-auto">
                <table class="w-full lux-table">
                    <thead><tr><th>Film</th><th>Jadwal Terjual</th></tr></thead>
                    <tbody>
                    @forelse($topMovies as $m)
                        <tr><td class="font-semibold">{{ $m->title }}</td><td class="text-gold">{{ $m->showtimes_count }} jadwal</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center py-8 text-muted">Belum ada data.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lux-card">
            <div class="p-5 border-b border-borderdark"><h4 class="font-semibold">Metode Pembayaran (Bulan Ini)</h4></div>
            <div class="overflow-x-auto">
                <table class="w-full lux-table">
                    <thead><tr><th>Metode</th><th>Transaksi</th><th>Pendapatan</th></tr></thead>
                    <tbody>
                    @forelse($paymentMethods as $pm)
                        <tr><td class="font-semibold">{{ $pm->payment_method }}</td><td>{{ $pm->trx }}</td><td class="text-gold">Rp {{ number_format($pm->revenue,0,',','.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-8 text-muted">Belum ada transaksi bulan ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
