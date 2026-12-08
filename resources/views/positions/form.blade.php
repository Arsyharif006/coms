@extends('layouts.app')
@section('title', $pos->exists ? 'Edit Jabatan' : 'Tambah Jabatan')
@section('breadcrumb', 'Jabatan / ' . ($pos->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $pos->exists ? 'Edit Jabatan' : 'Tambah Jabatan Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Tentukan nama jabatan dan departemen terkait</p>
            </div>
            <a href="{{ route('positions.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $pos->exists ? route('positions.update', $pos) : route('positions.store') }}" method="POST" class="p-6 sm:p-8 space-y-5">
            @csrf
            @if($pos->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Nama Jabatan <span class="text-dangerx">*</span></label>
                    <input name="name" value="{{ old('name', $pos->name) }}" class="lux-input" placeholder="Contoh: Staff Loket, Teknisi..." required>
                    @error('name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Departemen</label>
                    <select name="department_id" class="lux-input">
                        <option value="">-- Pilih Departemen --</option>
                        @foreach($deps as $d)
                            <option value="{{ $d->id }}" {{ old('department_id', $pos->department_id) == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('positions.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Jabatan</button>
            </div>
        </form>
    </div>
</div>
@endsection
