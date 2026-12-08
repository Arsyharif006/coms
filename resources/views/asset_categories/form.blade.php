@extends('layouts.app')
@section('title', $cat->exists ? 'Edit Kategori Aset' : 'Tambah Kategori Aset')
@section('breadcrumb', 'Kategori Aset / ' . ($cat->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $cat->exists ? 'Edit Kategori Aset' : 'Tambah Kategori Aset' }}</h3>
                <p class="text-xs text-muted mt-0.5">Kelompokkan jenis perangkat dan fasilitas bioskop</p>
            </div>
            <a href="{{ route('asset-categories.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $cat->exists ? route('asset-categories.update', $cat) : route('asset-categories.store') }}" method="POST" class="p-6 sm:p-8 space-y-5">
            @csrf
            @if($cat->exists) @method('PUT') @endif

            <div>
                <label class="lux-label">Nama Kategori <span class="text-dangerx">*</span></label>
                <input name="name" value="{{ old('name', $cat->name) }}" class="lux-input" required placeholder="Contoh: Projector, Audio System...">
                @error('name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="lux-label">Deskripsi</label>
                <textarea name="description" rows="3" class="lux-input" placeholder="Keterangan kategori aset...">{{ old('description', $cat->description) }}</textarea>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('asset-categories.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>
@endsection
