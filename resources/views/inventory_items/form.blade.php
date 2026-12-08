@extends('layouts.app')
@section('title', $item->exists ? 'Edit Barang' : 'Tambah Barang')
@section('breadcrumb', 'Inventori / ' . ($item->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $item->exists ? 'Edit Data Barang' : 'Tambah Barang Inventori' }}</h3>
                <p class="text-xs text-muted mt-0.5">Kelola satuan, batas minimum stok, dan deskripsi barang</p>
            </div>
            <a href="{{ route('inventory-items.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $item->exists ? route('inventory-items.update', $item) : route('inventory-items.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($item->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Nama Barang <span class="text-dangerx">*</span></label>
                    <input name="item_name" value="{{ old('item_name', $item->item_name) }}" class="lux-input" required placeholder="Kabel HDMI 10m">
                    @error('item_name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Kategori</label>
                    <select name="inventory_category_id" class="lux-input">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($cats as $c)
                            <option value="{{ $c->id }}" {{ old('inventory_category_id', $item->inventory_category_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 grid grid-cols-1 {{ !$item->exists ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-5">
                    <div>
                        <label class="lux-label">Satuan <span class="text-dangerx">*</span></label>
                        <input name="unit" list="units" value="{{ old('unit', $item->unit ?? 'Pcs') }}" class="lux-input" required>
                        <datalist id="units">
                            <option>Pcs</option><option>Box</option><option>Roll</option><option>Set</option><option>Pack</option><option>Liter</option><option>Meter</option>
                        </datalist>
                    </div>
                    <div>
                        <label class="lux-label">Minimum Stok <span class="text-dangerx">*</span></label>
                        <input name="minimum_stock" type="number" min="0" value="{{ old('minimum_stock', $item->minimum_stock ?? 5) }}" class="lux-input" required>
                    </div>
                    @if(!$item->exists)
                    <div>
                        <label class="lux-label">Stok Awal</label>
                        <input name="initial_stock" type="number" min="0" value="{{ old('initial_stock', 0) }}" class="lux-input">
                    </div>
                    @endif
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Deskripsi</label>
                    <textarea name="description" rows="3" class="lux-input" placeholder="Catatan atau spesifikasi barang...">{{ old('description', $item->description) }}</textarea>
                </div>
            </div>

            <div class="rounded-lg bg-elevated/60 border border-borderdark px-4 py-3 text-xs text-muted">
                Stok berjalan tidak dapat diubah manual dari form ini. Gunakan menu <b class="text-primarytext">Stock Opname (Stock In / Out)</b> agar tercatat di riwayat.
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('inventory-items.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Barang</button>
            </div>
        </form>
    </div>
</div>
@endsection
