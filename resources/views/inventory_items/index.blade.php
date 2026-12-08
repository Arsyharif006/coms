@extends('layouts.app')
@section('title', 'Manajemen Inventori')
@section('breadcrumb', 'Inventory / Daftar Barang')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Jenis Barang</p>
        <p class="text-2xl font-bold mt-1">{{ $stats['total'] }}</p>
    </div>
    <div class="lux-card p-5">
        <p class="text-xs text-muted uppercase tracking-wider">Total Stok</p>
        <p class="text-2xl font-bold mt-1">{{ number_format($stats['stock']) }}</p>
    </div>
    <div class="lux-card p-5 border !border-warningx/40">
        <p class="text-xs text-warningx uppercase tracking-wider">Low Stock</p>
        <p class="text-2xl font-bold text-warningx mt-1">{{ $stats['low'] }}</p>
    </div>
    <div class="lux-card p-5 border !border-dangerx/40">
        <p class="text-xs text-dangerx uppercase tracking-wider">Stok Habis</p>
        <p class="text-2xl font-bold text-dangerx mt-1">{{ $stats['out'] }}</p>
    </div>
</div>

@if($stats['low'] > 0)
<div class="bg-warningx/10 border border-warningx/40 text-warningx text-sm rounded-xl p-4 mb-6 flex flex-wrap items-center justify-between gap-3">
    <span>Ada <b>{{ $stats['low'] }}</b> barang di bawah minimum stok. Segera lakukan Stock In!</span>
    <a href="{{ route('inventory-items.index', ['stock_filter' => 'low']) }}" class="text-xs font-bold underline">Lihat Barang →</a>
</div>
@endif

<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" placeholder="Cari barang..." class="lux-input !w-48">
            <select name="category_id" class="lux-input !w-40">
                <option value="">Semua Kategori</option>
                @foreach($cats as $c)
                    <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="stock_filter" class="lux-input !w-36">
                <option value="">Semua Stok</option>
                <option value="aman" {{ request('stock_filter') == 'aman' ? 'selected' : '' }}>Aman</option>
                <option value="low" {{ request('stock_filter') == 'low' ? 'selected' : '' }}>Low</option>
                <option value="out" {{ request('stock_filter') == 'out' ? 'selected' : '' }}>Habis</option>
            </select>
            <button class="btn-dark !py-2.5">Filter</button>
            @if(array_filter(request()->only(['search','category_id','stock_filter'])))
                <a href="{{ route('inventory-items.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('stock-transactions.create', ['type' => 'stock_in']) }}" class="btn-dark !py-2.5">+ Stok Masuk</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('inventory-items.create') }}" class="btn-gold">+ Tambah Barang</a>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Kategori</th>
                    <th>Stok Saat Ini</th>
                    <th>Min. Stok</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $i)
                <tr>
                    <td>
                        <p class="font-semibold text-primarytext">{{ $i->item_name }}</p>
                        <p class="font-mono text-xs text-gold mt-0.5">{{ $i->item_code }} • {{ $i->unit }}</p>
                    </td>
                    <td class="text-xs text-secondarytext">{{ $i->category->name ?? '-' }}</td>
                    <td class="font-bold text-base {{ $i->stock_status == 'habis' ? 'text-dangerx' : ($i->stock_status == 'low' ? 'text-warningx' : 'text-primarytext') }}">
                        {{ $i->current_stock }}
                    </td>
                    <td class="text-muted text-xs">{{ $i->minimum_stock }}</td>
                    <td>
                        @if($i->stock_status == 'habis')
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-dangerx/15 text-dangerx">HABIS</span>
                        @elseif($i->stock_status == 'low')
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-warningx/15 text-warningx">LOW</span>
                        @else
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-successx/15 text-successx">AMAN</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('inventory-items.show', $i) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-12 text-muted">Belum ada barang inventori.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $items->links() }}
    </div>
</div>
@endsection
