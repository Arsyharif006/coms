@extends('layouts.app')
@section('title', 'Kategori Barang')
@section('breadcrumb', 'Inventory / Kategori')

@section('content')
<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" class="lux-input !w-60" placeholder="Cari kategori barang...">
            <button class="btn-dark !py-2.5">Cari</button>
            @if(request('search'))
                <a href="{{ route('inventory-categories.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('inventory-categories.create') }}" class="btn-gold">+ Tambah Kategori</a>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Jenis Barang</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cats as $c)
                <tr>
                    <td class="font-semibold text-primarytext">{{ $c->name }}</td>
                    <td class="text-secondarytext text-xs max-w-md">{{ $c->description ?? '-' }}</td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-gold/10 border border-gold/25 text-gold">
                            {{ $c->items_count }} barang
                        </span>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('inventory-categories.edit', $c) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Edit</a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center py-12 text-muted">Belum ada kategori barang.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $cats->links() }}
    </div>
</div>
@endsection
