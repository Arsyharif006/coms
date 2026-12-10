@extends('guest.layout')
@section('title', $movie->title . ' — COMS Luxury Cinema')

@section('content')
{{-- ============ HERO BACKDROP DETAIL ============ --}}
<section class="relative overflow-hidden border-b border-borderdark bg-[#09090B]">
    <div class="absolute inset-0 pointer-events-none">
        <img src="{{ $movie->poster_url }}" alt="" class="w-full h-full object-cover opacity-20 blur-2xl scale-110">
        <div class="absolute inset-0 bg-gradient-to-t from-[#0B0B0D] via-[#0B0B0D]/85 to-[#0B0B0D]/65"></div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 pb-12 relative">
        {{-- Breadcrumb --}}
        <nav class="text-xs text-muted flex items-center gap-2 mb-6">
            <a href="{{ route('guest.home') }}" class="hover:text-gold transition">Beranda</a>
            <span>/</span>
            <a href="{{ route('guest.home') }}#{{ $movie->status === 'now_showing' ? 'now-showing' : 'coming-soon' }}" class="hover:text-gold transition">
                {{ $movie->status === 'now_showing' ? 'Sedang Tayang' : 'Segera Tayang' }}
            </a>
            <span>/</span>
            <span class="text-secondarytext truncate">{{ $movie->title }}</span>
        </nav>

        <div class="grid md:grid-cols-[240px,1fr] lg:grid-cols-[280px,1fr] gap-8 items-start">
            {{-- Poster --}}
            <div class="lux-card overflow-hidden max-w-[260px] mx-auto md:mx-0 w-full border-gold/25 shadow-2xl">
                <div class="aspect-[2/3] bg-elevated relative">
                    <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="w-full h-full object-cover">
                    <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded {{ $movie->status === 'now_showing' ? 'bg-gold text-black' : 'bg-secondary/95 text-gold border border-gold/40' }}">
                        {{ strtoupper($movie->status_label) }}
                    </span>
                </div>
            </div>

            {{-- Info Film --}}
            <div class="space-y-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        @if($movie->age_rating)
                        <span class="text-xs font-bold px-2.5 py-1 rounded bg-gold/15 text-gold border border-gold/30">
                            {{ $movie->age_rating }}
                        </span>
                        @endif
                        <span class="text-xs px-3 py-1 rounded bg-elevated border border-borderdark text-secondarytext">
                            {{ $movie->genre }}
                        </span>
                        <span class="text-xs px-3 py-1 rounded bg-elevated border border-borderdark text-secondarytext font-mono">
                            {{ $movie->duration }} Menit
                        </span>
                        @if($movie->release_date)
                        <span class="text-xs px-3 py-1 rounded bg-elevated border border-borderdark text-secondarytext">
                            Rilis {{ $movie->release_date->format('d M Y') }}
                        </span>
                        @endif
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-primarytext leading-tight">
                        {{ $movie->title }}
                    </h1>

                    @if($movie->director)
                    <p class="text-sm text-muted mt-2">
                        Sutradara: <span class="text-primarytext font-semibold">{{ $movie->director }}</span>
                    </p>
                    @endif
                </div>

                @if($movie->synopsis)
                <div class="lux-card p-5 bg-[#141418]/80">
                    <h2 class="text-xs font-bold text-gold uppercase tracking-[0.2em] mb-2">Sinopsis</h2>
                    <p class="text-sm text-secondarytext leading-relaxed">{{ $movie->synopsis }}</p>
                </div>
                @endif

                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="#jadwal-tayang" class="btn-gold !py-2.5 !px-6">Lihat Jadwal Tayang ↓</a>
                    <a href="{{ route('guest.index') }}" class="btn-dark !py-2.5 !px-6">Cek Tiket &amp; Kursi</a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============ JADWAL TAYANG (XXI / CINÉPOLIS DATE TABS) ============ --}}
<div id="jadwal-tayang" class="max-w-7xl mx-auto px-4 sm:px-6 pt-12 scroll-mt-20">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-1.5 h-6 rounded-full bg-gold"></span>
                <h2 class="text-2xl font-bold tracking-tight">Jadwal Tayang</h2>
            </div>
            <p class="text-sm text-muted mt-1 ml-3.5">Pilih tanggal untuk melihat studio, jam tayang, dan sisa kursi</p>
        </div>
    </div>

    @if($showtimes->count())
        @php
            $hasTodayShowtime = $showtimes->keys()->contains(fn ($d) => \Carbon\Carbon::parse($d)->isToday());
        @endphp

        {{-- Date Selector Tabs (hanya tanggal hari ini yang aktif, tanggal lain di-disable sampai harinya tiba) --}}
        <div class="flex gap-2.5 overflow-x-auto pb-3 hide-scrollbar">
            @foreach($showtimes as $date => $slots)
                @php
                    $carbonDate = \Carbon\Carbon::parse($date);
                    $isToday = $carbonDate->isToday();
                    $isSelectable = $isToday;
                @endphp
                <button type="button"
                        @if(!$isSelectable) disabled aria-disabled="true" title="Pembelian hanya dibuka pada tanggal {{ $carbonDate->translatedFormat('d M Y') }}" @endif
                        class="date-tab shrink-0 px-4 py-3 rounded-xl border text-left transition min-w-[125px] {{ $isSelectable ? 'bg-gold text-black border-gold shadow-lg shadow-gold/15' : 'bg-card/50 border-borderdark/60 text-muted opacity-50 cursor-not-allowed' }}"
                        data-date="{{ $date }}">
                    <p class="text-[10px] uppercase tracking-wider font-bold {{ $isSelectable ? 'text-black/75' : 'text-muted' }}">
                        {{ $isToday ? 'Hari Ini' : $carbonDate->translatedFormat('l') }}
                    </p>
                    <p class="text-sm font-bold mt-0.5">{{ $carbonDate->translatedFormat('d M Y') }}</p>
                    <p class="text-[10px] mt-0.5 {{ $isSelectable ? 'text-black/75' : 'text-muted' }}">
                        {{ $isSelectable ? $slots->count() . ' jadwal' : 'Buka ' . $carbonDate->translatedFormat('d M') }}
                    </p>
                </button>
            @endforeach
        </div>

        @if(!$hasTodayShowtime)
        <div class="mt-4 lux-card p-6 border-gold/30 bg-elevated/60 text-center">
            <p class="text-sm font-semibold text-gold">Belum ada jadwal tayang untuk hari ini ({{ now()->translatedFormat('d M Y') }}).</p>
            <p class="text-xs text-secondarytext mt-1.5">
                Menu tanggal dan pembelian tiket hanya terbuka ketika tanggal jadwal sudah sesuai dengan hari ini. Silakan kembali besok atau pada tanggal tayang yang tertera di atas.
            </p>
        </div>
        @endif

        {{-- Showtimes per Date Panel --}}
        <div class="mt-4 space-y-5">
            @foreach($showtimes as $date => $slots)
                @php
                    $carbonPanelDate = \Carbon\Carbon::parse($date);
                    $isTodayPanel = $carbonPanelDate->isToday();
                    $byStudio = $slots->groupBy('studio_id');
                @endphp
                <div class="date-panel space-y-4 {{ $isTodayPanel ? '' : 'hidden' }}" data-date-panel="{{ $date }}">
                    @foreach($byStudio as $studioId => $studioSlots)
                        @php
                            $studio = $studioSlots->first()->studio;
                        @endphp
                        <div class="lux-card overflow-hidden">
                            <div class="px-5 py-4 border-b border-borderdark bg-secondary/70 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded bg-gold/15 text-gold border border-gold/30">
                                        {{ $studio->studio_type ?? 'Regular' }}
                                    </span>
                                    <div>
                                        <h3 class="font-bold text-base text-primarytext">{{ $studio->name ?? 'Studio' }}</h3>
                                        <p class="text-xs text-muted">{{ $studioSlots->count() }} jam tayang tersedia</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-[11px] text-muted uppercase tracking-wider">Harga Tiket</p>
                                    <p class="font-bold text-gold text-base">
                                        Rp {{ number_format($studioSlots->first()->ticket_price, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>

                            <div class="p-5 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                                @foreach($studioSlots as $s)
                                    @php
                                        $totalSeats = $s->studio->active_seats_count ?? $s->studio->capacity ?? 0;
                                        $soldSeats = $s->details_count ?? 0;
                                        $available = max(0, $totalSeats - $soldSeats);
                                        $isFull = $totalSeats > 0 && $available === 0;
                                        $canBuy = $movie->status === 'now_showing' && $s->showtime_date->isToday() && !$s->isExpired();
                                    @endphp
                                    @if($canBuy)
                                    <a href="{{ route('purchase.seats', $s) }}"
                                       class="block rounded-xl border p-3.5 transition group {{ $isFull ? 'border-dangerx/30 bg-dangerx/5 opacity-75 pointer-events-none' : 'border-borderdark bg-elevated hover:border-gold hover:shadow-lg hover:shadow-gold/10' }}">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-mono font-bold text-lg {{ $isFull ? 'text-dangerx' : 'text-primarytext group-hover:text-gold' }}">
                                                {{ substr($s->start_time, 0, 5) }}
                                            </span>
                                            <span class="text-[10px] font-mono text-muted">
                                                s/d {{ substr($s->end_time, 0, 5) }}
                                            </span>
                                        </div>
                                        <div class="mt-2.5 pt-2 border-t border-borderdark/70 flex items-center justify-between text-[11px]">
                                            @if($isFull)
                                                <span class="text-dangerx font-bold">PENUH</span>
                                            @else
                                                <span class="text-successx font-semibold">{{ $available }} kursi</span>
                                                <span class="text-gold font-bold group-hover:underline">Beli →</span>
                                            @endif
                                        </div>
                                    </a>
                                    @else
                                    <div class="block rounded-xl border p-3.5 border-borderdark bg-elevated/50 opacity-70">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-mono font-bold text-lg text-secondarytext">
                                                {{ substr($s->start_time, 0, 5) }}
                                            </span>
                                            <span class="text-[10px] font-mono text-muted">
                                                s/d {{ substr($s->end_time, 0, 5) }}
                                            </span>
                                        </div>
                                        <div class="mt-2.5 pt-2 border-t border-borderdark/70 flex items-center justify-between text-[11px]">
                                            @if($movie->status === 'now_showing')
                                                <span class="text-warningx font-bold uppercase tracking-wide">Hari Lain</span>
                                                <span class="text-muted">Hanya bisa dibeli hari ini</span>
                                            @else
                                                <span class="text-warningx font-bold uppercase tracking-wide">Segera Tayang</span>
                                                <span class="text-muted">Belum bisa dibeli</span>
                                            @endif
                                        </div>
                                    </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="mt-6 lux-card p-4 bg-elevated/50 flex flex-wrap items-center justify-between gap-3 text-xs text-secondarytext">
            <span>Pembelian online hanya tersedia untuk film <b class="text-gold">Sedang Tayang</b> pada jadwal <b class="text-gold">hari ini</b> (tanggal &amp; jam masih tersedia). Menu tanggal lain dinonaktifkan hingga tanggal tayangnya tiba.</span>
            <a href="{{ route('guest.index') }}" class="text-gold font-semibold hover:underline shrink-0">Cek Tiket &amp; Kursi →</a>
        </div>
    @else
        <div class="lux-card p-12 text-center">
            <p class="text-secondarytext font-semibold">Belum ada jadwal tayang untuk film ini.</p>
            @if($movie->status === 'coming_soon')
            <p class="text-xs text-muted mt-2">Film akan segera tayang — pantau terus jadwal terbarunya di COMS Luxury Cinema.</p>
            @endif
        </div>
    @endif

    <div class="flex flex-wrap gap-3 mt-10">
        <a href="{{ route('guest.home') }}" class="btn-dark !py-3 !px-6">← Kembali ke Daftar Film</a>
        <a href="{{ route('guest.index') }}" class="btn-gold !py-3 !px-6">Cek Tiket Saya</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const dateTabs = document.querySelectorAll('.date-tab');
    const datePanels = document.querySelectorAll('.date-panel');

    dateTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            if (tab.disabled) return;
            const selectedDate = tab.dataset.date;

            datePanels.forEach(panel => {
                panel.classList.toggle('hidden', panel.dataset.datePanel !== selectedDate);
            });

            dateTabs.forEach(t => {
                const active = t === tab;
                t.classList.toggle('bg-gold', active);
                t.classList.toggle('text-black', active);
                t.classList.toggle('border-gold', active);
                t.classList.toggle('shadow-lg', active);
                t.classList.toggle('shadow-gold/15', active);

                t.classList.toggle('bg-card', !active);
                t.classList.toggle('border-borderdark', !active);
                t.classList.toggle('text-secondarytext', !active);

                const subTexts = t.querySelectorAll('p');
                if (subTexts[0]) {
                    subTexts[0].classList.toggle('text-black/75', active);
                    subTexts[0].classList.toggle('text-gold', !active);
                }
                if (subTexts[2]) {
                    subTexts[2].classList.toggle('text-black/75', active);
                    subTexts[2].classList.toggle('text-muted', !active);
                }
            });
        });
    });
</script>
@endpush
