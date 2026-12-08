@extends('layouts.app')
@section('title', $studio->exists ? 'Edit Studio' : 'Tambah Studio')
@section('breadcrumb', 'Studios / ' . ($studio->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $studio->exists ? 'Edit Studio' : 'Tambah Studio Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Atur tipe studio, status operasional, dan konfigurasi kursi</p>
            </div>
            <a href="{{ route('studios.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $studio->exists ? route('studios.update', $studio) : route('studios.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($studio->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Nama Studio <span class="text-dangerx">*</span></label>
                    <input name="name" value="{{ old('name', $studio->name) }}" placeholder="Studio 1" class="lux-input" required>
                    @error('name')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Tipe Studio</label>
                    <select name="studio_type" class="lux-input">
                        @foreach(['Regular','VIP','IMAX','Premiere','Dolby'] as $t)
                            <option value="{{ $t }}" {{ old('studio_type', $studio->studio_type) == $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                @if(!$studio->exists)
                    <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-5">
                        <div>
                            <label class="lux-label">Status</label>
                            <select name="status" class="lux-input">
                                <option value="active" {{ old('status', $studio->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $studio->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div>
                            <label class="lux-label">Jumlah Baris <span class="text-dangerx">*</span></label>
                            <input name="rows" type="number" value="{{ old('rows', 8) }}" min="1" max="20" class="lux-input" required>
                        </div>
                        <div>
                            <label class="lux-label">Kursi per Baris <span class="text-dangerx">*</span></label>
                            <input name="seats_per_row" type="number" value="{{ old('seats_per_row', 12) }}" min="1" max="30" class="lux-input" required>
                        </div>
                    </div>
                @else
                    <div class="md:col-span-2">
                        <label class="lux-label">Status Operasional</label>
                        <select name="status" class="lux-input">
                            <option value="active" {{ old('status', $studio->status) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $studio->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                @endif

                <div class="md:col-span-2">
                    <label class="lux-label">Deskripsi</label>
                    <textarea name="description" class="lux-input" rows="3" placeholder="Fasilitas dan keunggulan studio...">{{ old('description', $studio->description) }}</textarea>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('studios.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Studio</button>
            </div>
        </form>
    </div>
</div>
@endsection
