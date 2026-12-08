@extends('layouts.app')
@section('title', $movie->exists ? 'Edit Film' : 'Tambah Film')
@section('breadcrumb', 'Movies / ' . ($movie->exists ? 'Edit' : 'Tambah'))

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $movie->exists ? 'Edit Data Film' : 'Tambah Film Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Lengkapi informasi film untuk ditampilkan di jadwal bioskop</p>
            </div>
            <a href="{{ route('movies.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $movie->exists ? route('movies.update', $movie) : route('movies.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($movie->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="lux-label">Judul Film <span class="text-dangerx">*</span></label>
                    <input name="title" value="{{ old('title', $movie->title) }}" class="lux-input" placeholder="Masukkan judul film..." required>
                    @error('title')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Genre <span class="text-dangerx">*</span></label>
                    <input name="genre" value="{{ old('genre', $movie->genre) }}" placeholder="Action, Drama, Sci-Fi..." class="lux-input" required>
                    @error('genre')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Durasi (menit) <span class="text-dangerx">*</span></label>
                    <input name="duration" type="number" min="1" value="{{ old('duration', $movie->duration) }}" placeholder="120" class="lux-input" required>
                    @error('duration')<p class="text-xs text-dangerx mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="lux-label">Rating Usia</label>
                    <select name="age_rating" class="lux-input">
                        @foreach(['SU','7+','13+','16+','18+'] as $a)
                            <option value="{{ $a }}" {{ old('age_rating', $movie->age_rating) == $a ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="lux-label">Sutradara</label>
                    <input name="director" value="{{ old('director', $movie->director) }}" placeholder="Nama sutradara..." class="lux-input">
                </div>

                <div>
                    <label class="lux-label">Tanggal Rilis</label>
                    <input name="release_date" type="date" value="{{ old('release_date', $movie->release_date?->format('Y-m-d')) }}" class="lux-input">
                </div>

                <div>
                    <label class="lux-label">Status Penayangan</label>
                    <select name="status" class="lux-input">
                        <option value="coming_soon" {{ old('status', $movie->status) == 'coming_soon' ? 'selected' : '' }}>Coming Soon</option>
                        <option value="now_showing" {{ old('status', $movie->status) == 'now_showing' ? 'selected' : '' }}>Now Showing</option>
                        <option value="ended" {{ old('status', $movie->status) == 'ended' ? 'selected' : '' }}>Ended</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Poster Film (JPG/PNG maks 2MB)</label>
                    <div class="flex flex-col sm:flex-row gap-4 items-start">
                        <input name="poster" type="file" accept="image/*" class="lux-input flex-1">
                        @if($movie->poster)
                            <img src="{{ $movie->poster_url }}" alt="Poster" class="h-24 w-16 object-cover rounded-lg border border-borderdark shrink-0">
                        @endif
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="lux-label">Sinopsis</label>
                    <textarea name="synopsis" rows="4" class="lux-input" placeholder="Ringkasan alur cerita film...">{{ old('synopsis', $movie->synopsis) }}</textarea>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('movies.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Film</button>
            </div>
        </form>
    </div>
</div>
@endsection
