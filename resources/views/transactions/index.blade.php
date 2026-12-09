@extends('layouts.app')
@section('title', 'Riwayat Transaksi')
@section('breadcrumb', 'Ticketing / Transaksi')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Revenue Hari Ini</p>
        <p class="text-xl font-bold text-gold mt-1">Rp {{ number_format($todayRev, 0, ',', '.') }}</p>
    </div>
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Transaksi Hari Ini</p>
        <p class="text-xl font-bold text-primarytext mt-1">{{ $todayTrx }}</p>
    </div>
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Total Data</p>
        <p class="text-xl font-bold text-primarytext mt-1">{{ $sales->total() }}</p>
    </div>
    <div class="lux-card p-5 flex items-center">
        <a href="{{ route('ticketing.index') }}" class="btn-gold w-full">+ Transaksi Baru</a>
    </div>
</div>

<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" placeholder="Kode TRX..." class="lux-input !w-48 font-mono uppercase">
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="lux-input !w-40">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="lux-input !w-40">
            <select name="status" class="lux-input !w-36">
                <option value="">Semua Status</option>
                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
            <button class="btn-dark !py-2.5">Filter</button>
            @if(request()->hasAny(['search','date_from','date_to','status']) && array_filter(request()->only(['search','date_from','date_to','status'])))
                <a href="{{ route('transactions.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Film / Studio</th>
                    <th>Kursi</th>
                    <th>Total</th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $s)
                <tr>
                    <td class="whitespace-nowrap">
                        <span class="font-mono text-xs font-bold text-gold">{{ $s->transaction_code }}</span>
                        <p class="text-[11px] text-muted mt-0.5">{{ $s->created_at->format('d M Y H:i') }}</p>
                    </td>
                    <td class="text-xs">
                        <p class="font-semibold text-primarytext">{{ $s->showtime->movie->title ?? '-' }}</p>
                        <p class="text-muted mt-0.5">{{ $s->showtime->studio->name ?? '-' }} • {{ $s->showtime->showtime_date?->format('d M') }} {{ $s->showtime->time_range ?? '' }}</p>
                    </td>
                    <td class="text-xs font-mono">
                        {{ implode(', ', array_slice($s->seats_snapshot ?? [], 0, 4)) }}{{ count($s->seats_snapshot ?? []) > 4 ? '...' : '' }}
                        <span class="text-muted">({{ $s->total_seats }})</span>
                    </td>
                    <td class="whitespace-nowrap">
                        <p class="font-bold text-primarytext">Rp {{ number_format($s->total_amount, 0, ',', '.') }}</p>
                        <p class="text-[11px] text-muted uppercase">{{ $s->payment_method }}</p>
                    </td>
                    <td class="text-xs text-secondarytext">{{ $s->user->name ?? '-' }}</td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $s->status == 'paid' ? 'bg-successx/15 text-successx' : 'bg-dangerx/15 text-dangerx' }}">
                            {{ ucfirst($s->status) }}
                        </span>
                        @if($s->status == 'paid' && $s->showtime && $s->showtime->isExpired())
                        <span class="block mt-1 text-[10px] font-bold px-2 py-0.5 rounded bg-dangerx/10 text-dangerx border border-dangerx/30 uppercase tracking-wider">Expired</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('transactions.show', $s) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-12 text-muted">Belum ada transaksi.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $sales->links() }}
    </div>
</div>
@endsection
