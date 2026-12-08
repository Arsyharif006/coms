@extends('layouts.app')
@section('title', $show->exists ? 'Edit Jadwal Tayang' : 'Buat Jadwal Tayang')
@section('breadcrumb', 'Jadwal Tayang / ' . ($show->exists ? 'Edit' : 'Buat'))

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="lux-card overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-borderdark bg-secondary/60 flex items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-primarytext">{{ $show->exists ? 'Edit Jadwal Tayang' : 'Buat Jadwal Tayang Baru' }}</h3>
                <p class="text-xs text-muted mt-0.5">Tentukan film, studio, jam tayang, dan harga tiket</p>
            </div>
            <a href="{{ route('showtimes.index') }}" class="btn-dark !py-2 !px-3.5 text-xs">← Kembali</a>
        </div>

        <form action="{{ $show->exists ? route('showtimes.update', $show) : route('showtimes.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
            @csrf
            @if($show->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="lux-label">Film <span class="text-dangerx">*</span></label>
                    <select name="movie_id" class="lux-input" required>
                        @foreach($movies as $m)
                            <option value="{{ $m->id }}" {{ old('movie_id', $show->movie_id) == $m->id ? 'selected' : '' }}>
                                {{ $m->title }} ({{ $m->duration }} mnt)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="lux-label">Studio <span class="text-dangerx">*</span></label>
                    <select name="studio_id" class="lux-input" required>
                        @foreach($studios as $st)
                            <option value="{{ $st->id }}" {{ old('studio_id', $show->studio_id) == $st->id ? 'selected' : '' }}>
                                {{ $st->name }} — {{ $st->studio_type }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label class="lux-label">Tanggal Tayang <span class="text-dangerx">*</span></label>
                        <input name="showtime_date" type="date" value="{{ old('showtime_date', $show->showtime_date?->format('Y-m-d')) }}" min="{{ date('Y-m-d') }}" class="lux-input" required>
                    </div>
                    <div>
                        <label class="lux-label">Jam Mulai <span class="text-dangerx">*</span></label>
                        <input name="start_time" type="time" value="{{ old('start_time', $show->start_time ? substr($show->start_time, 0, 5) : '') }}" class="lux-input" required>
                    </div>
                    <div>
                        <label class="lux-label">Jam Selesai <span class="text-muted font-normal lowercase">(opsional)</span></label>
                        <input name="end_time" type="time" value="{{ old('end_time', $show->end_time ? substr($show->end_time, 0, 5) : '') }}" class="lux-input">
                    </div>
                </div>

                <div>
                    <label class="lux-label">Harga Tiket (Rp) <span class="text-dangerx">*</span></label>
                    <input name="ticket_price" type="number" min="0" value="{{ old('ticket_price', $show->ticket_price ?? 35000) }}" class="lux-input" required>
                </div>

                <div>
                    <label class="lux-label">Status</label>
                    <select name="status" class="lux-input">
                        <option value="scheduled" {{ old('status', $show->status) == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                        <option value="completed" {{ old('status', $show->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled" {{ old('status', $show->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
            </div>

            <div class="pt-5 border-t border-borderdark flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('showtimes.index') }}" class="btn-dark">Batal</a>
                <button type="submit" class="btn-gold">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>
@endsection
