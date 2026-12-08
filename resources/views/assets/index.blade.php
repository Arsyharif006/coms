@extends('layouts.app')
@section('title', 'Manajemen Aset')
@section('breadcrumb', 'Management / Aset')

@section('content')
<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input name="search" value="{{ request('search') }}" placeholder="Cari aset / kode..." class="lux-input !w-48">
            <select name="category_id" class="lux-input !w-40">
                <option value="">Semua Kategori</option>
                @foreach($cats as $c)
                    <option value="{{ $c->id }}" {{ request('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="condition" class="lux-input !w-32">
                <option value="">Kondisi</option>
                @foreach(['good'=>'Good','fair'=>'Fair','poor'=>'Poor','damaged'=>'Damaged'] as $k => $v)
                    <option value="{{ $k }}" {{ request('condition') == $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
            <select name="status" class="lux-input !w-36">
                <option value="">Status</option>
                @foreach(['available'=>'Available','in_use'=>'In Use','under_maintenance'=>'Maintenance','broken'=>'Broken'] as $k => $v)
                    <option value="{{ $k }}" {{ request('status') == $k ? 'selected' : '' }}>{{ $v }}</option>
                @endforeach
            </select>
            <button class="btn-dark !py-2.5">Filter</button>
            @if(array_filter(request()->only(['search','category_id','condition','status'])))
                <a href="{{ route('assets.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>

        @if(auth()->user()->isAdmin())
            <div class="flex gap-2">
                <a href="{{ route('asset-categories.index') }}" class="btn-dark !py-2.5">Kategori</a>
                <a href="{{ route('assets.create') }}" class="btn-gold">+ Tambah Aset</a>
            </div>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Aset</th>
                    <th>Kategori / Lokasi</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $a)
                <tr>
                    <td>
                        <div class="flex gap-3 items-center">
                            <img src="{{ $a->image_url }}" alt="{{ $a->asset_name }}" class="w-11 h-11 rounded-lg object-cover border border-borderdark shrink-0">
                            <div>
                                <p class="font-semibold text-primarytext">{{ $a->asset_name }}</p>
                                <p class="font-mono text-xs text-gold mt-0.5">{{ $a->asset_code }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="text-xs text-secondarytext">
                        <p class="font-medium text-primarytext">{{ $a->category->name ?? '-' }}</p>
                        <p class="text-muted mt-0.5">{{ $a->location }}</p>
                    </td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $a->condition == 'good' ? 'bg-successx/15 text-successx' : ($a->condition == 'fair' ? 'bg-infox/15 text-infox' : ($a->condition == 'poor' ? 'bg-warningx/15 text-warningx' : 'bg-dangerx/15 text-dangerx')) }}">
                            {{ $a->condition_label }}
                        </span>
                    </td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $a->status == 'available' ? 'bg-successx/15 text-successx' : ($a->status == 'in_use' ? 'bg-infox/15 text-infox' : ($a->status == 'under_maintenance' ? 'bg-warningx/15 text-warningx' : 'bg-dangerx/15 text-dangerx')) }}">
                            {{ $a->status_label }}
                        </span>
                    </td>
                    <td class="text-right">
                        <a href="{{ route('assets.show', $a) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-12 text-muted">Belum ada data aset.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $assets->links() }}
    </div>
</div>
@endsection
