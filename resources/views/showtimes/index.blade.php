@extends('layouts.app')
@section('title', 'Jadwal Tayang')
@section('breadcrumb', 'Ticketing / Jadwal Tayang')

@section('content')
<div class="lux-card overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-borderdark flex flex-wrap gap-4 justify-between items-center bg-secondary/40">
        <form class="flex flex-wrap items-center gap-2.5">
            <input type="date" name="date" value="{{ request('date') }}" class="lux-input !w-44">
            <select name="movie_id" class="lux-input !w-52">
                <option value="">Semua Film</option>
                @foreach($movies as $m)
                    <option value="{{ $m->id }}" {{ request('movie_id') == $m->id ? 'selected' : '' }}>{{ $m->title }}</option>
                @endforeach
            </select>
            <button class="btn-dark !py-2.5">Filter</button>
            @if(request()->hasAny(['date','movie_id']) && (request('date') || request('movie_id')))
                <a href="{{ route('showtimes.index') }}" class="btn-dark !py-2.5 text-xs">Reset</a>
            @endif
        </form>

        @if(auth()->user()->isAdmin())
            <a href="{{ route('showtimes.create') }}" class="btn-gold">+ Buat Jadwal</a>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="lux-table">
            <thead>
                <tr>
                    <th>Film</th>
                    <th>Studio</th>
                    <th>Tanggal</th>
                    <th>Jam Tayang</th>
                    <th>Harga Tiket</th>
                    <th>Terjual</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($shows as $s)
                <tr>
                    <td class="font-semibold text-primarytext">{{ $s->movie->title ?? '-' }}</td>
                    <td class="text-secondarytext">{{ $s->studio->name ?? '-' }}</td>
                    <td class="whitespace-nowrap">{{ $s->showtime_date->format('d M Y') }}</td>
                    <td class="text-gold font-mono font-semibold whitespace-nowrap">{{ $s->time_range }}</td>
                    <td class="whitespace-nowrap font-medium">Rp {{ number_format($s->ticket_price, 0, ',', '.') }}</td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-infox/15 text-infox border border-infox/25">
                            {{ $s->details_count }} tiket
                        </span>
                    </td>
                    <td>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-md {{ $s->status == 'scheduled' ? 'bg-successx/15 text-successx' : ($s->status == 'completed' ? 'bg-muted/15 text-muted' : 'bg-dangerx/15 text-dangerx') }}">
                            {{ ucfirst($s->status) }}
                        </span>
                    </td>
                    <td class="text-right">
                        <a href="{{ route('showtimes.show', $s) }}" class="btn-dark !px-3 !py-1.5 !text-xs">Detail</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-12 text-muted">Belum ada jadwal tayang.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-6 py-4 border-t border-borderdark bg-secondary/30">
        {{ $shows->links() }}
    </div>
</div>
@endsection
