@extends('layouts.app')
@section('title','Dashboard')
@section('breadcrumb','Home / Dashboard')
@section('content')

{{-- ============ ADMIN ============ --}}
@if($view === 'admin')
<div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
    @foreach($stats as $s)
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">{{ $s[0] }}</p><p class="text-3xl font-bold mt-2">{{ $s[1] }}</p><div class="w-full h-1 bg-elevated rounded mt-3"><div class="h-1 bg-{{ $s[3] }} rounded" style="width:60%"></div></div></div>
    @endforeach
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Pendapatan Hari Ini</p><p class="text-2xl font-bold text-gold mt-2">Rp {{ number_format($today_revenue,0,',','.') }}</p><p class="text-xs text-muted mt-1">{{ $today_trx }} transaksi</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Jadwal Aktif</p><p class="text-2xl font-bold mt-2">{{ $active_showtimes }}</p><p class="text-xs text-muted mt-1">showtime terjadwal</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Maintenance Terbuka</p><p class="text-2xl font-bold {{ $pending_maintenance ? 'text-warningx' : '' }} mt-2">{{ $pending_maintenance }}</p><p class="text-xs text-muted mt-1">laporan belum selesai</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Stok Menipis</p><p class="text-2xl font-bold {{ $low_stock ? 'text-dangerx' : '' }} mt-2">{{ $low_stock }}</p><p class="text-xs text-muted mt-1">item di bawah minimum</p></div>
</div>

<div class="lux-card">
    <div class="p-5 border-b border-borderdark flex justify-between items-center"><h4 class="font-semibold">Transaksi Terakhir</h4><a href="{{ route('transactions.index') }}" class="text-sm text-gold hover:underline">Lihat semua →</a></div>
    <table class="w-full lux-table">
        <thead><tr><th>Kode</th><th>Film</th><th>Kasir</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($latest_sales as $s)
        <tr>
            <td class="font-mono text-xs text-gold">{{ $s->transaction_code }}</td>
            <td>{{ $s->showtime->movie->title ?? '-' }}</td>
            <td class="text-secondarytext">{{ $s->user->name ?? '-' }}</td>
            <td class="font-semibold">Rp {{ number_format($s->total_amount,0,',','.') }}</td>
            <td><span class="text-xs px-2 py-1 rounded {{ $s->status=='paid'?'bg-successx/15 text-successx':'bg-dangerx/15 text-dangerx' }}">{{ ucfirst($s->status) }}</span></td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center py-8 text-muted">Belum ada transaksi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{-- ============ SUPERVISOR ============ --}}
@elseif($view === 'supervisor')
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Pendapatan Hari Ini</p><p class="text-2xl font-bold text-gold mt-2">Rp {{ number_format($today_revenue,0,',','.') }}</p><p class="text-xs text-muted mt-1">{{ $today_trx }} transaksi</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Pendapatan Bulan Ini</p><p class="text-2xl font-bold mt-2">Rp {{ number_format($month_revenue,0,',','.') }}</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Jadwal Aktif</p><p class="text-2xl font-bold mt-2">{{ $active_showtimes }}</p><p class="text-xs text-muted mt-1">{{ $now_showing }} film tayang</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Maintenance Terbuka</p><p class="text-2xl font-bold {{ $open_maintenance ? 'text-warningx' : '' }} mt-2">{{ $open_maintenance }}</p><p class="text-xs text-muted mt-1">{{ $critical_maintenance }} prioritas kritis</p></div>
    <div class="lux-card p-5 border-l-2 border-dangerx"><p class="text-xs text-muted uppercase tracking-wider">Aset Bermasalah</p><p class="text-2xl font-bold text-dangerx mt-2">{{ $problem_assets }}</p><p class="text-xs text-muted mt-1">under maintenance / broken</p></div>
</div>

<div class="lux-card">
    <div class="p-5 border-b border-borderdark flex justify-between items-center"><h4 class="font-semibold">Transaksi Terakhir</h4><a href="{{ route('transactions.index') }}" class="text-sm text-gold hover:underline">Lihat semua →</a></div>
    <table class="w-full lux-table">
        <thead><tr><th>Kode</th><th>Film</th><th>Kasir</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($latest_sales as $s)
        <tr>
            <td class="font-mono text-xs text-gold">{{ $s->transaction_code }}</td>
            <td>{{ $s->showtime->movie->title ?? '-' }}</td>
            <td class="text-secondarytext">{{ $s->user->name ?? '-' }}</td>
            <td class="font-semibold">Rp {{ number_format($s->total_amount,0,',','.') }}</td>
            <td><span class="text-xs px-2 py-1 rounded {{ $s->status=='paid'?'bg-successx/15 text-successx':'bg-dangerx/15 text-dangerx' }}">{{ ucfirst($s->status) }}</span></td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center py-8 text-muted">Belum ada transaksi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{-- ============ TICKETING STAFF ============ --}}
@elseif($view === 'ticketing')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Penjualan Hari Ini</p><p class="text-2xl font-bold text-gold mt-2">Rp {{ number_format($today_revenue,0,',','.') }}</p><p class="text-xs text-muted mt-1">{{ $today_trx }} transaksi</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Kursi Terjual</p><p class="text-2xl font-bold mt-2">{{ $today_seats }}</p><p class="text-xs text-muted mt-1">hari ini</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Film Tayang</p><p class="text-2xl font-bold mt-2">{{ $now_showing->count() }}</p><p class="text-xs text-muted mt-1">now showing</p></div>
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">Jadwal Hari Ini</p><p class="text-2xl font-bold mt-2">{{ $today_showtimes->count() }}</p><p class="text-xs text-muted mt-1">showtime berjalan</p></div>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-8">
    <div class="lux-card">
        <div class="p-5 border-b border-borderdark"><h4 class="font-semibold">Film Now Showing</h4></div>
        <div class="divide-y divide-borderdark">
            @forelse($now_showing as $m)
            <div class="px-5 py-3 flex justify-between items-center">
                <div><p class="font-semibold text-sm">{{ $m->title }}</p><p class="text-xs text-muted">{{ $m->genre }} • {{ $m->duration }} menit • {{ $m->age_rating }}</p></div>
                <a href="{{ route('movies.show', $m) }}" class="text-xs text-gold hover:underline">Detail</a>
            </div>
            @empty
            <p class="p-5 text-sm text-muted">Belum ada film tayang.</p>
            @endforelse
        </div>
    </div>

    <div class="lux-card">
        <div class="p-5 border-b border-borderdark flex justify-between items-center"><h4 class="font-semibold">Jadwal Hari Ini</h4><a href="{{ route('showtimes.index') }}" class="text-xs text-gold hover:underline">Semua jadwal →</a></div>
        <div class="divide-y divide-borderdark">
            @forelse($today_showtimes as $s)
            <div class="px-5 py-3 flex justify-between items-center">
                <div><p class="font-semibold text-sm">{{ $s->movie->title ?? '-' }}</p><p class="text-xs text-muted">{{ $s->studio->name ?? '-' }}</p></div>
                <div class="text-right"><p class="text-sm font-mono text-gold">{{ $s->time_range }}</p><p class="text-xs text-muted">Rp {{ number_format($s->ticket_price,0,',','.') }}</p></div>
            </div>
            @empty
            <p class="p-5 text-sm text-muted">Tidak ada jadwal hari ini.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="lux-card">
    <div class="p-5 border-b border-borderdark flex justify-between items-center"><h4 class="font-semibold">Penjualan Hari Ini</h4><a href="{{ route('transactions.index') }}" class="text-sm text-gold hover:underline">Riwayat →</a></div>
    <table class="w-full lux-table">
        <thead><tr><th>Kode</th><th>Film</th><th>Kursi</th><th>Total</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($latest_sales as $s)
        <tr>
            <td class="font-mono text-xs text-gold">{{ $s->transaction_code }}</td>
            <td>{{ $s->showtime->movie->title ?? '-' }}</td>
            <td class="text-secondarytext">{{ $s->total_seats }} kursi</td>
            <td class="font-semibold">Rp {{ number_format($s->total_amount,0,',','.') }}</td>
            <td><a href="{{ route('transactions.show', $s) }}" class="btn-dark !px-3 !py-1 !text-xs">Detail</a></td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center py-8 text-muted">Belum ada penjualan hari ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{-- ============ MAINTENANCE STAFF ============ --}}
@elseif($view === 'maintenance')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @foreach($stats as $s)
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">{{ $s[0] }}</p><p class="text-3xl font-bold text-{{ $s[3] }} mt-2">{{ $s[1] }}</p></div>
    @endforeach
</div>

<div class="lux-card mb-8">
    <div class="p-5 border-b border-borderdark flex justify-between items-center">
        <h4 class="font-semibold">Tugas Saya</h4>
        <a href="{{ route('maintenance.index') }}" class="btn-gold !py-2 !px-4 !text-xs">+ Laporkan Masalah</a>
    </div>
    <table class="w-full lux-table">
        <thead><tr><th>Kode Tugas</th><th>Aset</th><th>Laporan</th><th>Tenggat</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($my_tasks as $t)
        <tr>
            <td class="font-mono text-xs text-gold">{{ $t->task_code }}</td>
            <td class="font-semibold">{{ $t->report->asset->asset_name ?? '-' }}</td>
            <td class="text-secondarytext max-w-[240px] truncate text-xs">{{ $t->report->problem_description ?? '-' }}</td>
            <td class="text-secondarytext">{{ $t->due_date?->format('d M Y') ?? '-' }}</td>
            <td><span class="text-xs px-2 py-1 rounded {{ $t->task_status=='pending'?'bg-warningx/15 text-warningx':'bg-infox/15 text-infox' }}">{{ str_replace('_',' ',ucfirst($t->task_status)) }}</span></td>
            <td>@if($t->report)<a href="{{ route('maintenance.show', $t->report) }}" class="btn-dark !px-3 !py-1 !text-xs">Kerjakan</a>@endif</td>
        </tr>
        @empty
        <tr><td colspan="6" class="text-center py-8 text-muted">Belum ada tugas untuk Anda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="lux-card">
        <div class="p-5 border-b border-borderdark"><h4 class="font-semibold">Laporan Terbuka</h4></div>
        <div class="divide-y divide-borderdark">
            @forelse($open_reports as $rp)
            <a href="{{ route('maintenance.show', $rp) }}" class="px-5 py-3 flex justify-between items-center hover:bg-elevated/60 block">
                <div><p class="font-mono text-xs text-gold">{{ $rp->report_code }}</p><p class="text-sm font-semibold">{{ $rp->asset->asset_name ?? '-' }}</p><p class="text-xs text-muted truncate max-w-[260px]">{{ $rp->problem_description }}</p></div>
                <span class="text-xs px-2 py-1 rounded {{ $rp->priority=='critical'?'bg-dangerx/15 text-dangerx':($rp->priority=='high'?'bg-warningx/15 text-warningx':'bg-infox/15 text-infox') }}">{{ ucfirst($rp->priority) }}</span>
            </a>
            @empty
            <p class="p-5 text-sm text-muted">Tidak ada laporan terbuka.</p>
            @endforelse
        </div>
    </div>

    <div class="lux-card">
        <div class="p-5 border-b border-borderdark"><h4 class="font-semibold">Riwayat Perawatan Terakhir</h4></div>
        <div class="divide-y divide-borderdark">
            @forelse($recent_history as $h)
            <div class="px-5 py-3">
                <p class="text-sm"><b>{{ $h->asset->asset_name ?? '-' }}</b> <span class="text-xs text-muted">oleh {{ $h->technician->full_name ?? '-' }}</span></p>
                <p class="text-xs text-secondarytext truncate">{{ $h->action_description }}</p>
                <p class="text-xs text-muted mt-1">{{ $h->action_date->format('d M Y') }} • Kondisi: <span class="capitalize">{{ $h->result_condition ?? '-' }}</span></p>
            </div>
            @empty
            <p class="p-5 text-sm text-muted">Belum ada riwayat.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- ============ INVENTORY STAFF ============ --}}
@elseif($view === 'inventory')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @foreach($stats as $s)
    <div class="lux-card p-5"><p class="text-xs text-muted uppercase tracking-wider">{{ $s[0] }}</p><p class="text-3xl font-bold text-{{ $s[3] }} mt-2">{{ $s[1] }}</p></div>
    @endforeach
</div>

<div class="lux-card mb-8">
    <div class="p-5 border-b border-borderdark flex justify-between items-center">
        <h4 class="font-semibold">⚠ Stok Menipis</h4>
        <a href="{{ route('stock-transactions.create') }}" class="btn-gold !py-2 !px-4 !text-xs">+ Catat Stok Masuk</a>
    </div>
    <table class="w-full lux-table">
        <thead><tr><th>Kode</th><th>Barang</th><th>Kategori</th><th>Stok</th><th>Minimum</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($low_stock_items as $it)
        <tr>
            <td class="font-mono text-xs text-gold">{{ $it->item_code }}</td>
            <td class="font-semibold">{{ $it->item_name }}</td>
            <td class="text-secondarytext">{{ $it->category->name ?? '-' }}</td>
            <td class="font-bold {{ $it->current_stock <= 0 ? 'text-dangerx' : 'text-warningx' }}">{{ $it->current_stock }} {{ $it->unit }}</td>
            <td class="text-secondarytext">{{ $it->minimum_stock }}</td>
            <td><a href="{{ route('inventory-items.show', $it) }}" class="btn-dark !px-3 !py-1 !text-xs">Detail</a></td>
        </tr>
        @empty
        <tr><td colspan="6" class="text-center py-8 text-successx">Semua stok aman. ✓</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="lux-card">
    <div class="p-5 border-b border-borderdark flex justify-between items-center"><h4 class="font-semibold">Transaksi Stok Terakhir</h4><a href="{{ route('stock-transactions.index') }}" class="text-sm text-gold hover:underline">Semua →</a></div>
    <table class="w-full lux-table">
        <thead><tr><th>Kode</th><th>Barang</th><th>Tipe</th><th>Qty</th><th>Tanggal</th></tr></thead>
        <tbody>
        @forelse($latest_transactions as $tx)
        <tr>
            <td class="font-mono text-xs text-gold">{{ $tx->transaction_code }}</td>
            <td>{{ $tx->item->item_name ?? '-' }}</td>
            <td><span class="text-xs px-2 py-1 rounded {{ $tx->transaction_type=='stock_in'?'bg-successx/15 text-successx':'bg-warningx/15 text-warningx' }}">{{ $tx->transaction_type=='stock_in'?'MASUK':'KELUAR' }}</span></td>
            <td class="font-semibold">{{ $tx->quantity }}</td>
            <td class="text-secondarytext">{{ \Carbon\Carbon::parse($tx->transaction_date)->format('d M Y') }}</td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center py-8 text-muted">Belum ada transaksi stok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif

{{-- ============ TANPA ROLE ============ --}}
@if($view === 'staff')
<div class="lux-card p-8 max-w-xl mx-auto text-center mt-10">
    <div class="w-14 h-14 mx-auto rounded-xl bg-gradient-to-br from-gold to-gold-dark flex items-center justify-center mb-4"><i data-lucide="user-x" class="w-7 h-7 text-black"></i></div>
    <h3 class="text-lg font-semibold">Akun Belum Memiliki Role</h3>
    <p class="text-sm text-muted mt-2">Halo {{ auth()->user()->name }}, akun Anda belum ditugaskan ke bagian mana pun. Hubungi administrator untuk mendapatkan akses.</p>
    <div class="flex justify-center gap-3 mt-6">
        <a href="{{ route('settings') }}" class="btn-dark">Edit Profil</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn-gold">Logout</button></form>
    </div>
</div>
@endif

@endsection
