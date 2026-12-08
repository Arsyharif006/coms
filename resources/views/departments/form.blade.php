@extends('layouts.app')
@section('title', $dep->exists ? 'Edit Departemen' : 'Tambah Departemen')
@section('breadcrumb', 'Departemen / ' . ($dep->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $dep->exists ? 'Edit Departemen' : 'Tambah Departemen Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Kelola unit departemen dalam struktur organisasi</p>
            </div>
            <a href="{{ route('departments.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $dep->exists ? route('departments.update', $dep) : route('departments.store') }}" method="POST" class="p-6 sm:p-8 space-y-5">
            @csrf
            @if($dep->exists) @method('PUT') @endif

            <div>
                <label class="lux-label">Nama Departemen <span class="text-dangerx">*</span></label>
                <input name="name" value="{{ old('name', $dep->name) }}" class="lux-input" placeholder="Contoh: Operasional, Ticketing..." required>
                @error('name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="lux-label">Deskripsi</label>
                <textarea name="description" class="lux-input" rows="3" placeholder="Tugas dan tanggung jawab departemen...">{{ old('description', $dep->description) }}</textarea>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('departments.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Departemen</button>
            </div>
        </form>
    </div>
</div>
@endsection
