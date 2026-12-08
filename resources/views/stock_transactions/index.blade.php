@extends('layouts.app')
@section('title', 'Stock Opname & Transaksi')
@section('breadcrumb', 'Inventory / Stock Opname')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Masuk Hari Ini</p>
        <p class="text-2xl font-bold text-successx mt-1">+{{ $in }}</p>
    </div>
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Keluar Hari Ini</p>
        <p class="text-2xl font-bold text-warningx mt-1">-{{ $out }}</p>
    </div>
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Total Records</p>
        <p class="text-2xl font-bold mt-1">{{ $trx->total() }}</p>
    </div>
    <div class="lux-card p-5 flex gap-2 items-center">
        <a href="{{ route('stock-transactions.create', ['type' => 'stock_in']) }}" class="btn-gold flex-1 !py-2.5">+ In</a>
        <a href="{{ route('stock-transactions.create', ['type' => 'stock_out']) }}" class="btn-dark flex-1 !py-2.5">- Out</a>
    </div>
</div>

<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" placeholder="Kode ST-..." class="lux-input !w-44 font-mono uppercase">
            <select name="type" class="lux-input !w-36">
                <option value="">Semua Tipe</option>
                <option value="stock_in" {{ request('type') == 'stock_in' ? 'selected' : '' }}>Stock In</option>
                <option value="stock_out" {{ request('type') == 'stock_out' ? 'selected' : '' }}>Stock Out</option>
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="lux-input !w-40">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="lux-input !w-40">
            <button class="btn-dark !py-2.5">Filter</button>
            @if(array_filter(request()->only(['search','type','date_from','date_to'])))
                <a href="{{ route('stock-transactions.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Kode / Tanggal</th>
                    <th>Barang</th>
                    <th>Tipe</th>
                    <th>Qty</th>
                    <th>Perubahan Stok</th>
                    <th>Petugas &amp; Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($trx as $t)
                <tr>
                    <td class="whitespace-nowrap">
                        <p class="font-mono text-xs font-bold text-gold">{{ $t->transaction_code }}</p>
                        <p class="text-xs text-muted mt-0.5">{{ $t->transaction_date->format('d M Y') }}</p>
                    </td>
                    <td>
                        <p class="font-semibold text-primarytext">{{ $t->item->item_name ?? '-' }}</p>
                        <p class="text-xs font-mono text-muted mt-0.5">{{ $t->item->item_code ?? '' }}</p>
                    </td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $t->transaction_type == 'stock_in' ? 'bg-successx/15 text-successx' : 'bg-warningx/15 text-warningx' }}">
                            {{ $t->transaction_type == 'stock_in' ? 'STOCK IN' : 'STOCK OUT' }}
                        </span>
                    </td>
                    <td class="font-bold whitespace-nowrap">{{ $t->quantity }} {{ $t->item->unit ?? '' }}</td>
                    <td class="text-xs font-mono whitespace-nowrap">
                        <span class="text-muted">{{ $t->stock_before }}</span>
                        <span class="text-gold mx-1">→</span>
                        <span class="font-bold text-primarytext">{{ $t->stock_after }}</span>
                    </td>
                    <td class="text-xs">
                        <p class="font-medium text-primarytext">{{ $t->creator->name ?? '-' }}</p>
                        @if($t->notes)
                            <p class="text-muted mt-0.5">{{ $t->notes }}</p>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-12 text-muted">Belum ada transaksi stok.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $trx->links() }}
    </div>
</div>
@endsection
