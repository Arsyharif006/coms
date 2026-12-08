@extends('layouts.app')
@section('title', 'Kategori Aset')
@section('breadcrumb', 'Aset / Kategori')

@section('content')
<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" class="lux-input !w-60" placeholder="Cari kategori aset...">
            <button class="btn-dark !py-2.5">Cari</button>
            @if(request('search'))
                <a href="{{ route('asset-categories.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('asset-categories.create') }}" class="btn-gold">+ Tambah Kategori</a>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Aset</th>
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
                            {{ $c->assets_count }} aset
                        </span>
                    </td>
                    <td class="text-right whitespace-nowrap space-x-1.5">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('asset-categories.edit', $c) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Edit</a>
                            <form action="{{ route('asset-categories.destroy', $c) }}" method="POST" class="inline"
                                  data-confirm="Hapus kategori aset {{ $c->name }}?" data-confirm-title="Hapus Kategori Aset" data-confirm-btn="Ya, Hapus">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs px-3 py-1.5 rounded-lg bg-dangerx/15 text-dangerx border border-dangerx/30 hover:bg-dangerx hover:text-white transition">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center py-12 text-muted">Belum ada kategori aset.</td>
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
