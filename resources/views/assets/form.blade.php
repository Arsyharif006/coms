@extends('layouts.app')
@section('title', $asset->exists ? 'Edit Aset' : 'Tambah Aset')
@section('breadcrumb', 'Aset / ' . ($asset->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $asset->exists ? 'Edit Data Aset' : 'Tambah Aset Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Catat informasi perangkat, lokasi penempatan, dan kondisi terkini</p>
            </div>
            <a href="{{ route('assets.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($asset->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Nama Aset <span class="text-dangerx">*</span></label>
                    <input name="asset_name" value="{{ old('asset_name', $asset->asset_name) }}" class="lux-input" required placeholder="Projector Epson EB-...">
                    @error('asset_name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Kategori</label>
                    <select name="asset_category_id" class="lux-input">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($cats as $c)
                            <option value="{{ $c->id }}" {{ old('asset_category_id', $asset->asset_category_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="lux-label">Lokasi <span class="text-dangerx">*</span></label>
                    <input name="location" value="{{ old('location', $asset->location) }}" class="lux-input" required placeholder="Studio 1 / Ruang Proyektor">
                </div>

                <div>
                    <label class="lux-label">Tanggal Pembelian</label>
                    <input name="purchase_date" type="date" value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d')) }}" class="lux-input">
                </div>

                <div>
                    <label class="lux-label">Kondisi</label>
                    <select name="condition" class="lux-input">
                        <option value="good" {{ old('condition', $asset->condition) == 'good' ? 'selected' : '' }}>Good</option>
                        <option value="fair" {{ old('condition', $asset->condition) == 'fair' ? 'selected' : '' }}>Fair</option>
                        <option value="poor" {{ old('condition', $asset->condition) == 'poor' ? 'selected' : '' }}>Poor</option>
                        <option value="damaged" {{ old('condition', $asset->condition) == 'damaged' ? 'selected' : '' }}>Damaged</option>
                    </select>
                </div>

                <div>
                    <label class="lux-label">Status</label>
                    <select name="status" class="lux-input">
                        <option value="available" {{ old('status', $asset->status) == 'available' ? 'selected' : '' }}>Available</option>
                        <option value="in_use" {{ old('status', $asset->status) == 'in_use' ? 'selected' : '' }}>In Use</option>
                        <option value="under_maintenance" {{ old('status', $asset->status) == 'under_maintenance' ? 'selected' : '' }}>Under Maintenance</option>
                        <option value="broken" {{ old('status', $asset->status) == 'broken' ? 'selected' : '' }}>Broken</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Foto Aset (maks 2MB)</label>
                    <div class="flex flex-col sm:flex-row gap-4 items-start">
                        <input name="image" type="file" accept="image/*" class="lux-input flex-1">
                        @if($asset->image)
                            <img src="{{ $asset->image_url }}" alt="Foto Aset" class="h-20 w-20 object-cover rounded-lg border border-borderdark shrink-0">
                        @endif
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Deskripsi</label>
                    <textarea name="description" rows="3" class="lux-input" placeholder="Spesifikasi atau catatan tambahan...">{{ old('description', $asset->description) }}</textarea>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('assets.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Aset</button>
            </div>
        </form>
    </div>
</div>
@endsection
