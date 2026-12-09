@extends('guest.layout')
@section('title', 'COMS Luxury Cinema — Sedang Tayang & Jadwal Film')

@section('content')
@php
    $heroMovies = $nowShowing->count() ? $nowShowing->take(4) : $comingSoon->take(4);
    $todayIds = $todayShowingIds ?? [];
    $todayCount = count($todayIds);
    $allGenres = $nowShowing->merge($comingSoon)
        ->pluck('genre')
        ->filter()
        ->flatMap(fn ($g) => array_map('trim', explode(',', $g)))
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp

{{-- ============ HERO SPOTLIGHT (CINÉPOLIS / XXI STYLE) ============ --}}
<section class="relative overflow-hidden border-b border-borderdark bg-[#09090B]">
    @if($heroMovies->count())
        @foreach($heroMovies as $idx => $hero)
        <div class="hero-slide {{ $idx === 0 ? '' : 'hidden' }}" data-hero-index="{{ $idx }}" data-hero-title="{{ $hero->title }}">
            {{-- Wide Backdrop (diambil versi landscape dari TMDB, fallback poster blur) --}}
            <div class="absolute inset-0 pointer-events-none">
                <img src="{{ $hero->poster_url }}" alt="" class="hero-backdrop-img w-full h-full object-cover object-center opacity-30 sm:opacity-25 blur-xl scale-105 transition-all duration-500">
                <div class="absolute inset-0 bg-gradient-to-r from-[#0B0B0D]/95 via-[#0B0B0D]/75 to-[#0B0B0D]/35"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-[#0B0B0D] via-[#0B0B0D]/35 to-[#0B0B0D]/55"></div>
            </div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-7 pb-12 sm:pt-10 sm:pb-16 md:py-16 relative">
                <div class="grid md:grid-cols-[1fr,260px] lg:grid-cols-[1fr,300px] gap-6 md:gap-8 items-center">
                    {{-- Left Info --}}
                    <div class="space-y-3.5 sm:space-y-4 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            @if(in_array($hero->id, $todayIds))
                            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.2em] sm:tracking-[0.25em] px-2.5 sm:px-3 py-1 rounded-full bg-successx text-black animate-pulse">
                                Tayang Hari Ini
                            </span>
                            @else
                            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.2em] sm:tracking-[0.25em] px-2.5 sm:px-3 py-1 rounded-full bg-gold text-black">
                                {{ $hero->status === 'now_showing' ? 'Sedang Tayang' : 'Segera Tayang' }}
                            </span>
                            @endif
                            @if($hero->age_rating)
                            <span class="text-[10px] sm:text-[11px] font-bold px-2.5 py-1 rounded-full bg-elevated border border-borderdark text-primarytext">
                                {{ $hero->age_rating }}
                            </span>
                            @endif
                            <span class="text-[11px] sm:text-xs text-secondarytext">{{ $hero->genre }} • {{ $hero->duration }} Menit</span>
                        </div>

                        <h1 class="text-2xl sm:text-4xl lg:text-5xl font-bold tracking-tight leading-[1.15] text-primarytext">
                            {{ $hero->title }}
                        </h1>

                        @if($hero->synopsis)
                        <p class="text-sm sm:text-base text-secondarytext max-w-2xl leading-relaxed line-clamp-3">
                            {{ $hero->synopsis }}
                        </p>
                        @endif

                        @if($hero->showtimes->count())
                        <div class="hidden sm:block pt-1">
                            <p class="text-[11px] uppercase tracking-widest text-muted mb-2">Jadwal Terdekat</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($hero->showtimes->take(4) as $s)
                                <a href="{{ route('guest.movie', $hero) }}"
                                   class="px-3 py-1.5 rounded-lg bg-elevated/90 border border-borderdark hover:border-gold/60 text-xs font-mono text-primarytext transition">
                                    <span class="text-gold font-bold">{{ substr($s->start_time, 0, 5) }}</span>
                                    <span class="text-muted mx-1">•</span>
                                    <span>{{ $s->studio->name ?? 'Studio' }}</span>
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <div class="flex flex-col sm:flex-row flex-wrap gap-2.5 sm:gap-3 pt-2">
                            <a href="{{ route('guest.movie', $hero) }}" class="btn-gold w-full sm:w-auto !py-2.5 sm:!py-3 !px-5 sm:!px-7 text-xs sm:text-sm inline-flex items-center justify-center gap-2">
                                <span>Lihat Detail &amp; Jadwal</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                            <a href="{{ route('guest.index') }}" class="btn-dark w-full sm:w-auto !py-2.5 sm:!py-3 !px-5 sm:!px-6 text-xs sm:text-sm inline-flex items-center justify-center gap-2">
                                <svg class="w-4 h-4 text-gold" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                                </svg>
                                <span>Cek Tiket &amp; Kursi</span>
                            </a>
                        </div>
                    </div>

                    {{-- Right Poster --}}
                    <a href="{{ route('guest.movie', $hero) }}" class="hidden md:block group">
                        <div class="aspect-[2/3] rounded-2xl overflow-hidden border border-gold/30 shadow-2xl shadow-black/70 bg-elevated relative">
                            <img src="{{ $hero->poster_url }}" alt="{{ $hero->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition flex items-end p-4">
                                <span class="text-xs font-semibold text-gold">Klik untuk detail film →</span>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
        @endforeach

        {{-- Hero Switcher Dots / Thumbnails --}}
        @if($heroMovies->count() > 1)
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pb-10 relative z-10 -mt-6">
            <div class="flex items-center gap-2.5 overflow-x-auto pb-1 hide-scrollbar">
                <span class="text-[11px] uppercase tracking-widest text-muted mr-1 shrink-0">Sorotan:</span>
                @foreach($heroMovies as $idx => $hero)
                <button type="button"
                        class="hero-dot px-3 py-1.5 rounded-lg text-xs font-medium border transition shrink-0 {{ $idx === 0 ? 'bg-gold/15 border-gold text-gold' : 'bg-elevated/80 border-borderdark text-white hover:text-gold' }}"
                        data-target="{{ $idx }}">
                    {{ \Illuminate\Support\Str::limit($hero->title, 24) }}
                </button>
                @endforeach
            </div>
        </div>
        @endif
    @else
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-16 relative">
            <p class="text-gold text-xs tracking-[0.3em] uppercase font-semibold">Nonton Film Favorit Anda</p>
            <h1 class="text-3xl md:text-5xl font-bold mt-3 leading-tight">Sensasi Bioskop Mewah<br>di COMS Luxury Cinema</h1>
            <p class="text-secondarytext mt-3 max-w-xl text-sm md:text-base">Pilih film, jadwal, dan cek ketersediaan kursi Anda dengan mudah.</p>
            <div class="flex gap-3 mt-6">
                <a href="{{ route('guest.index') }}" class="btn-gold !py-3 !px-7">Cek Tiket Saya</a>
            </div>
        </div>
    @endif
</section>

{{-- ============ QUICK BAR: CARI FILM & LACAK TIKET ============ --}}
<div class="max-w-7xl mx-auto px-4 sm:px-6 w-full">
    <section class="-mt-6 relative z-20 lux-card p-4 sm:p-5 bg-[#141418]/95 backdrop-blur-xl border-borderdark shadow-2xl">
        <div class="grid lg:grid-cols-[1fr,auto,1fr] gap-4 items-center">
            {{-- Filter Film --}}
            <div class="relative min-w-0">
                <svg class="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" id="movie-search-input"
                       placeholder="Cari judul film atau genre..."
                       class="lux-input !pl-10 !py-2.5 bg-elevated/80">
            </div>

            <div class="hidden lg:block w-px h-8 bg-borderdark"></div>

            {{-- Quick Cek Tiket --}}
            <form method="GET" action="{{ route('guest.index') }}" class="flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                    <svg class="w-4 h-4 text-gold absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                    </svg>
                    <input type="text" name="code" placeholder="Kode struk: TRX-..."
                           class="lux-input !pl-10 !py-2.5 text-xs sm:text-sm font-mono uppercase bg-elevated/80" autocomplete="off" spellcheck="false">
                </div>
                <button type="submit" class="btn-gold w-full sm:w-auto !py-2.5 !px-5 text-xs sm:text-sm shrink-0">Cek Kursi</button>
            </form>
        </div>

        {{-- Genre Pills --}}
        @if($allGenres->count())
        <div class="flex items-center gap-2 overflow-x-auto pt-3.5 mt-3.5 border-t border-borderdark/70 pb-0.5 hide-scrollbar">
            <span class="text-[11px] uppercase tracking-wider text-muted shrink-0">Genre:</span>
            <button type="button" class="genre-pill px-3 py-1 rounded-full text-xs font-semibold bg-gold text-black transition shrink-0" data-genre="all">Semua</button>
            @foreach($allGenres as $genre)
            <button type="button" class="genre-pill px-3 py-1 rounded-full text-xs font-medium bg-elevated border border-borderdark text-secondarytext hover:text-gold hover:border-gold/40 transition shrink-0" data-genre="{{ strtolower($genre) }}">
                {{ $genre }}
            </button>
            @endforeach
        </div>
        @endif
    </section>

    {{-- ============ NOW SHOWING ============ --}}
    @if($nowShowing->count())
    <section id="now-showing" class="pt-12 scroll-mt-20">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-gold"></span>
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Sedang Tayang</h2>
                    @if($todayCount)
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-successx text-black">
                        {{ $todayCount }} Tayang Hari Ini
                    </span>
                    @endif
                </div>
                <p class="text-sm text-muted mt-1 ml-3.5">Klik poster film untuk melihat sinopsis lengkap &amp; jadwal studio — film bertanda hijau bisa dibeli untuk jadwal hari ini</p>
            </div>
            <span class="text-xs text-gold font-semibold bg-gold/10 border border-gold/30 px-3.5 py-1.5 rounded-full">
                {{ $nowShowing->count() }} Film Tersedia
            </span>
        </div>

        <div id="now-showing-carousel" class="flex gap-2.5 overflow-x-auto snap-x snap-mandatory py-3 -mx-4 px-4 sm:mx-0 sm:px-0 sm:py-0 sm:grid sm:grid-cols-3 lg:grid-cols-4 sm:gap-5 lg:gap-6 hide-scrollbar">
            @foreach($nowShowing as $m)
            @php
                $studioTypes = $m->showtimes->pluck('studio.studio_type')->filter()->unique()->values();
                $isToday = in_array($m->id, $todayIds);
            @endphp
            <a href="{{ route('guest.movie', $m) }}"
               class="movie-card now-showing-card group lux-card overflow-hidden flex flex-col shrink-0 w-[42vw] sm:w-auto snap-center hover:border-gold/60 sm:hover:-translate-y-1 transition-all duration-300"
               data-title="{{ strtolower($m->title) }}"
               data-genre="{{ strtolower($m->genre ?? '') }}">
                {{-- Poster --}}
                <div class="aspect-[3/4] sm:aspect-[2/3] bg-elevated relative overflow-hidden">
                    <img src="{{ $m->poster_url }}" alt="{{ $m->title }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#17171B] via-transparent to-black/30"></div>

                    {{-- Top Badges --}}
                    <div class="absolute top-2.5 left-2.5 right-2.5 sm:top-3 sm:left-3 sm:right-3 flex justify-end items-start gap-2">
                        @if($isToday)
                        <span class="text-[8px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 rounded bg-successx text-black shadow animate-pulse">
                            TAYANG HARI INI
                        </span>
                        @else
                        <span class="text-[8px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 rounded bg-gold text-black shadow">
                            NOW SHOWING
                        </span>
                        @endif
                    </div>

                    {{-- Bottom Studio Format Badges --}}
                    @if($studioTypes->count())
                    <div class="absolute bottom-2 left-2 sm:bottom-3 sm:left-3 flex flex-wrap gap-1 max-w-[70%]">
                        @foreach($studioTypes as $stType)
                        <span class="text-[9px] sm:text-[10px] font-bold uppercase px-1.5 sm:px-2 py-0.5 rounded bg-black/80 text-gold border border-gold/40 backdrop-blur-sm">
                            {{ $stType }}
                        </span>
                        @endforeach
                    </div>
                    @endif

                    {{-- Bottom-Right Age Rating (di atas judul sebelah kanan) --}}
                    @if($m->age_rating)
                    <span class="absolute bottom-2 right-2 sm:bottom-3 sm:right-3 text-[9px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 rounded bg-black/85 text-primarytext border border-white/20 backdrop-blur-sm">
                        {{ $m->age_rating }}
                    </span>
                    @endif
                </div>

                {{-- Card Body --}}
                <div class="p-2.5 sm:p-4 flex-1 flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-[11px] sm:text-base leading-snug text-white group-hover:text-gold transition line-clamp-2">
                            {{ $m->title }}
                        </h3>
                        <p class="text-[10px] sm:text-xs text-muted mt-0.5 sm:mt-1 truncate">{{ $m->genre }} • {{ $m->duration }} mnt</p>

                        @if($m->showtimes->count())
                        <div class="hidden sm:flex mt-3 flex-wrap gap-1.5">
                            @foreach($m->showtimes->take(3) as $s)
                            <span class="text-[10px] px-2 py-0.5 rounded font-mono {{ $s->showtime_date->isToday() ? 'bg-successx/15 text-successx border border-successx/40' : 'bg-elevated text-secondarytext border border-borderdark' }}">
                                {{ substr($s->start_time, 0, 5) }}
                            </span>
                            @endforeach
                            @if($m->showtimes->count() > 3)
                            <span class="text-[10px] px-1.5 py-0.5 text-gold font-semibold">+{{ $m->showtimes->count() - 3 }}</span>
                            @endif
                        </div>
                        @endif
                    </div>

                    <div class="mt-2 sm:mt-4 pt-2 sm:pt-3 border-t border-borderdark/60 flex items-center justify-between text-[10px] sm:text-xs font-semibold text-gold">
                        <span>Detail &amp; Jadwal</span>
                        <span class="group-hover:translate-x-1 transition-transform">→</span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- ============ COMING SOON ============ --}}
    @if($comingSoon->count())
    <section id="coming-soon" class="pt-16 scroll-mt-20">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-secondarytext"></span>
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Segera Tayang</h2>
                </div>
                <p class="text-sm text-muted mt-1 ml-3.5">Nantikan penayangan perdananya di COMS Luxury Cinema</p>
            </div>
            <span class="text-xs text-secondarytext font-semibold bg-elevated border border-borderdark px-3.5 py-1.5 rounded-full">
                {{ $comingSoon->count() }} Film
            </span>
        </div>

        <div id="coming-soon-grid" class="flex gap-2.5 overflow-x-auto snap-x snap-mandatory pb-3 -mx-4 pl-5 pr-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-3 lg:grid-cols-4 sm:gap-5 lg:gap-6 hide-scrollbar">
            @foreach($comingSoon as $idx => $m)
            <a href="{{ route('guest.movie', $m) }}"
               class="movie-card coming-soon-card group lux-card overflow-hidden flex flex-col shrink-0 w-[42vw] sm:w-auto snap-start hover:border-gold/50 hover:-translate-y-1 transition-all duration-300 {{ $idx >= 12 ? 'sm:hidden' : '' }}"
               data-cs-index="{{ $idx }}"
               data-title="{{ strtolower($m->title) }}"
               data-genre="{{ strtolower($m->genre ?? '') }}">
                <div class="aspect-[3/4] sm:aspect-[2/3] bg-elevated relative overflow-hidden">
                    <img src="{{ $m->poster_url }}" alt="{{ $m->title }}"
                         class="w-full h-full object-cover opacity-80 group-hover:opacity-100 group-hover:scale-105 transition duration-500" loading="lazy">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#17171B] via-transparent to-black/30"></div>
                    <div class="absolute top-2.5 left-2.5 right-2.5 sm:top-3 sm:left-3 sm:right-3 flex justify-end items-start gap-2">
                        <span class="text-[8px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 rounded bg-secondary/95 text-gold border border-gold/40">
                            COMING SOON
                        </span>
                    </div>
                    @if($m->age_rating)
                    <span class="absolute bottom-2 right-2 sm:bottom-3 sm:right-3 text-[9px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 rounded bg-black/85 text-primarytext border border-white/20 backdrop-blur-sm">
                        {{ $m->age_rating }}
                    </span>
                    @endif
                </div>
                <div class="p-2.5 sm:p-4 flex-1 flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-[11px] sm:text-base leading-snug text-white group-hover:text-gold transition line-clamp-2">
                            {{ $m->title }}
                        </h3>
                        <p class="text-[10px] sm:text-xs text-muted mt-0.5 sm:mt-1.5 truncate">{{ $m->genre }} • {{ $m->duration }} mnt</p>
                    </div>
                    <div class="mt-2 sm:mt-4 pt-2 sm:pt-3 border-t border-borderdark/60 flex items-center justify-between text-[10px] sm:text-xs">
                        <span class="text-gold font-semibold truncate">{{ $m->release_date?->format('d M Y') ?? 'Segera' }}</span>
                        <span class="text-secondarytext group-hover:text-gold transition shrink-0">→</span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>

        @if($comingSoon->count() > 12)
        <div id="coming-soon-more-wrap" class="hidden sm:flex justify-center mt-8">
            <button type="button" id="btn-coming-soon-more"
                    class="btn-dark !py-2.5 !px-6 text-xs sm:text-sm border-gold/40 text-gold hover:bg-gold hover:text-black transition">
                Lihat Lebih Lanjut (+{{ min(12, $comingSoon->count() - 12) }} Film)
            </button>
        </div>
        @endif
    </section>
    @endif

    {{-- Empty state for filter --}}
    <div id="no-movie-match" class="hidden py-16 text-center lux-card mt-10">
        <p class="text-secondarytext font-semibold">Tidak ada film yang cocok dengan pencarian Anda.</p>
        <p class="text-xs text-muted mt-1">Coba kata kunci atau genre lain.</p>
    </div>

    @if(!$nowShowing->count() && !$comingSoon->count())
    <section class="py-20 text-center text-muted lux-card mt-10">Belum ada film yang terdaftar saat ini.</section>
    @endif

    {{-- ============ STUDIO & PENGALAMAN ============ --}}
    @if(isset($studios) && $studios->count())
    <section id="experiences" class="pt-16 scroll-mt-20">
        <div class="mb-6">
            <div class="flex items-center gap-2">
                <span class="w-1.5 h-6 rounded-full bg-gold"></span>
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Cari Tahu Studio COMS</h2>
            </div>
            <p class="text-sm text-muted mt-1 ml-3.5">Geser daftar studio, lalu klik salah satu untuk melihat detail kelasnya (VIP, Regular, IMAX, dll.)</p>
        </div>

        <div class="flex gap-3.5 overflow-x-auto snap-x snap-mandatory pb-3 -mx-4 pl-6 pr-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-4 sm:gap-4 hide-scrollbar">
            @foreach($studios as $studio)
            @php
                $studioBg = match ($studio->studio_type) {
                    'VIP', 'Premiere' => asset('images/studios/vip-studio.jpg'),
                    'IMAX', 'Dolby' => asset('images/studios/imax-studio.jpg'),
                    default => asset('images/studios/regular-studio.jpg'),
                };
                $features = match ($studio->studio_type) {
                    'VIP' => [
                        'Kursi recliner elektrik dengan sandaran kaki',
                        'Selimut & bantal eksklusif di setiap kursi',
                        'Layanan pelanggan khusus (dedicated butler)',
                        'Akses lounge VIP sebelum penayangan',
                    ],
                    'IMAX' => [
                        'Layar raksasa IMAX beresolusi tinggi',
                        'Proyektor laser dengan warna lebih tajam',
                        'Sistem audio surround khas IMAX',
                        'Kursi berjarak lega untuk kenyamanan maksimal',
                    ],
                    'Premiere' => [
                        'Luxury recliner empuk dengan sandaran kaki',
                        'Butler service untuk pesanan makanan & minuman',
                        'Private lounge eksklusif',
                        'Pintu masuk khusus penonton Premiere',
                    ],
                    'Dolby' => [
                        'Sistem audio Dolby Atmos yang mendalam',
                        'Tata suara multidimensi 360°',
                        'Kursi empuk dengan jarak lega',
                        'Pencahayaan ambience yang nyaman',
                    ],
                    default => [
                        'Proyektor resolusi tinggi',
                        'Sistem audio surround',
                        'Tata kursi ergonomis',
                        'Harga tiket paling terjangkau',
                    ],
                };
            @endphp
            <button type="button"
                    class="studio-card relative overflow-hidden lux-card p-5 text-left shrink-0 w-[86vw] sm:w-auto snap-start hover:border-gold/40 hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between cursor-pointer group"
                    data-studio-id="{{ $studio->id }}">
                <img src="{{ $studioBg }}" alt="{{ $studio->studio_type }}" class="absolute inset-0 w-full h-full object-cover opacity-35 group-hover:opacity-45 group-hover:scale-105 transition duration-500 pointer-events-none">
                <div class="absolute inset-0 bg-gradient-to-t from-[#0D0D11] via-[#131318]/80 to-[#131318]/65 pointer-events-none"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded bg-gold/15 text-gold border border-gold/30 backdrop-blur-sm">
                            {{ $studio->studio_type }}
                        </span>
                        <span class="text-xs text-primarytext/80 font-mono">{{ $studio->active_seats_count ?: $studio->capacity }} Kursi</span>
                    </div>
                    <h3 class="font-bold text-base text-white">{{ $studio->name }}</h3>
                    <p class="text-xs text-secondarytext mt-2 leading-relaxed">
                        {{ $studio->description ?: 'Dilengkapi proyektor resolusi tinggi, sistem audio surround, dan tata kursi ergonomis.' }}
                    </p>
                </div>
                <div class="relative z-10 mt-4 pt-3 border-t border-borderdark/60 flex items-center justify-between text-xs font-semibold text-gold">
                    <span>Lihat Detail Studio</span>
                    <span class="group-hover:translate-x-1 transition-transform">→</span>
                </div>
            </button>

            {{-- Template detail studio (diisi ke modal saat diklik) --}}
            <template id="studio-tpl-{{ $studio->id }}">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded bg-gold/15 text-gold border border-gold/30">
                            Studio {{ $studio->studio_type }}
                        </span>
                        <span class="text-xs text-muted font-mono">{{ $studio->active_seats_count ?: $studio->capacity }} kursi</span>
                    </div>

                    <div>
                        <h4 class="font-bold text-lg text-primarytext">{{ $studio->name }}</h4>
                        <p class="text-sm text-secondarytext mt-2 leading-relaxed">
                            {{ $studio->description ?: 'Dilengkapi proyektor resolusi tinggi, sistem audio surround, dan tata kursi ergonomis.' }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-borderdark bg-elevated p-4">
                        <p class="text-[11px] uppercase tracking-wider text-gold font-bold mb-2.5">Fasilitas {{ $studio->studio_type }}</p>
                        <ul class="space-y-2">
                            @foreach($features as $feature)
                            <li class="flex items-start gap-2.5 text-xs text-secondarytext">
                                <span class="text-successx font-bold mt-px">✓</span>
                                <span>{{ $feature }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="text-[11px] text-muted leading-relaxed">
                        Harga tiket menyesuaikan jadwal tayang di studio ini. Klik film lalu pilih jam tayang hari ini untuk membeli tiket.
                    </p>
                </div>
            </template>
            @endforeach
        </div>

        {{-- Modal detail studio --}}
        <div id="studio-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
            <div class="absolute inset-0 bg-black/75 backdrop-blur-sm" data-studio-close></div>
            <div class="relative mx-4 sm:mx-auto my-10 sm:my-16 max-w-lg lux-card overflow-hidden shadow-2xl">
                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-borderdark bg-secondary/70">
                    <h3 id="studio-modal-title" class="font-bold text-base text-primarytext">Detail Studio</h3>
                    <button type="button" data-studio-close
                            class="w-8 h-8 rounded-lg border border-borderdark bg-elevated text-secondarytext hover:text-gold hover:border-gold/50 transition flex items-center justify-center"
                            aria-label="Tutup">✕</button>
                </div>
                <div id="studio-modal-body" class="p-5 max-h-[65vh] overflow-y-auto"></div>
            </div>
        </div>
    </section>
    @endif

    {{-- ============ CTA CEK TIKET ============ --}}
    <section class="mt-16 lux-card p-7 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 relative overflow-hidden"
             style="background: linear-gradient(135deg, rgba(212,175,101,0.12) 0%, rgba(23,23,27,0.95) 60%);">
        <div class="max-w-xl">
            <span class="text-[11px] font-bold uppercase tracking-[0.25em] text-gold">E-Ticket &amp; Seat Map</span>
            <h3 class="text-xl sm:text-2xl font-bold mt-2">Sudah Memiliki Struk Transaksi?</h3>
            <p class="text-sm text-secondarytext mt-2 leading-relaxed">
                Masukkan nomor transaksi Anda di halaman <strong class="text-primarytext">Cek Tiket</strong> untuk melihat posisi kursi Anda serta peta kursi studio yang sudah terisi secara langsung.
            </p>
        </div>
        <a href="{{ route('guest.index') }}" class="btn-gold !py-3.5 !px-8 shrink-0 inline-flex items-center gap-2">
            <span>Buka Halaman Cek Tiket</span>
            <span>→</span>
        </a>
    </section>
</div>
@endsection

@push('scripts')
<script>
    // Hero switcher
    const heroDots = document.querySelectorAll('.hero-dot');
    const heroSlides = document.querySelectorAll('.hero-slide');
    heroDots.forEach(dot => {
        dot.addEventListener('click', () => {
            const target = dot.dataset.target;
            heroSlides.forEach(s => s.classList.toggle('hidden', s.dataset.heroIndex !== target));
            heroDots.forEach(d => {
                const active = d.dataset.target === target;
                d.classList.toggle('bg-gold/15', active);
                d.classList.toggle('border-gold', active);
                d.classList.toggle('text-gold', active);
                d.classList.toggle('bg-elevated/80', !active);
                d.classList.toggle('border-borderdark', !active);
                d.classList.toggle('text-white', !active);
            });
        });
    });

    // Mobile Coverflow Carousel untuk Sedang Tayang (default tengah menonjol + kiri kanan, looping kanan-kiri)
    (function () {
        const carousel = document.getElementById('now-showing-carousel');
        if (!carousel) return;

        const originalCards = Array.from(carousel.querySelectorAll('.now-showing-card'));
        if (!originalCards.length) return;

        const canLoop = originalCards.length >= 2;
        const beforeClones = [];
        const afterClones = [];

        if (canLoop) {
            const beforeFrag = document.createDocumentFragment();
            const afterFrag = document.createDocumentFragment();

            originalCards.forEach((card) => {
                const bClone = card.cloneNode(true);
                bClone.dataset.carouselClone = '1';
                bClone.classList.add('sm:hidden');
                beforeClones.push(bClone);
                beforeFrag.appendChild(bClone);

                const aClone = card.cloneNode(true);
                aClone.dataset.carouselClone = '1';
                aClone.classList.add('sm:hidden');
                afterClones.push(aClone);
                afterFrag.appendChild(aClone);
            });

            carousel.insertBefore(beforeFrag, originalCards[0]);
            carousel.appendChild(afterFrag);
        }

        let isFiltering = false;
        let isAdjusting = false;
        let settleTimer = null;

        function getAllCards() {
            return Array.from(carousel.querySelectorAll('.now-showing-card'));
        }

        function updateCoverflow() {
            const allCards = getAllCards();
            if (window.innerWidth >= 640) {
                allCards.forEach((c) => {
                    c.style.transform = '';
                    c.style.opacity = '';
                    c.style.zIndex = '';
                });
                return;
            }
            const centerX = carousel.scrollLeft + carousel.clientWidth / 2;
            allCards.forEach((c) => {
                if (c.classList.contains('hidden')) return;
                const cCenter = c.offsetLeft + c.offsetWidth / 2;
                const distRatio = Math.min(1, Math.abs(centerX - cCenter) / (c.offsetWidth * 0.95));
                const scale = 1.06 - distRatio * 0.18;
                const opacity = 1 - distRatio * 0.38;
                c.style.transform = `scale(${scale.toFixed(3)})`;
                c.style.opacity = opacity.toFixed(2);
                c.style.zIndex = String(Math.round((1 - distRatio) * 20));
            });
        }

        function jumpScroll(delta) {
            isAdjusting = true;
            carousel.style.scrollSnapType = 'none';
            carousel.scrollLeft += delta;
            void carousel.offsetWidth;
            carousel.style.scrollSnapType = '';
            updateCoverflow();
            requestAnimationFrame(() => { isAdjusting = false; });
        }

        function wrapIfNeeded(forceStrict) {
            if (!canLoop || isFiltering || isAdjusting || window.innerWidth >= 640) return;
            const firstOrig = originalCards[0];
            const firstAfter = afterClones[0];
            const setWidth = firstAfter.offsetLeft - firstOrig.offsetLeft;
            if (setWidth <= 0) return;

            const centerX = carousel.scrollLeft + carousel.clientWidth / 2;
            const minZone = forceStrict ? firstOrig.offsetLeft : firstOrig.offsetLeft - setWidth * 0.45;
            const maxZone = forceStrict ? firstAfter.offsetLeft : firstAfter.offsetLeft + setWidth * 0.45;

            if (centerX < minZone) {
                jumpScroll(setWidth);
            } else if (centerX >= maxZone) {
                jumpScroll(-setWidth);
            }
        }

        function centerDefaultCard() {
            if (window.innerWidth >= 640 || isFiltering) return;
            const target = originalCards[0];
            if (!target) return;
            isAdjusting = true;
            carousel.style.scrollSnapType = 'none';
            carousel.scrollLeft = Math.max(0, target.offsetLeft + target.offsetWidth / 2 - carousel.clientWidth / 2);
            void carousel.offsetWidth;
            carousel.style.scrollSnapType = '';
            updateCoverflow();
            requestAnimationFrame(() => { isAdjusting = false; });
        }

        carousel.addEventListener('scroll', () => {
            if (isAdjusting) return;
            requestAnimationFrame(() => {
                wrapIfNeeded(false);
                updateCoverflow();
            });
            clearTimeout(settleTimer);
            settleTimer = setTimeout(() => wrapIfNeeded(true), 120);
        }, { passive: true });

        window.addEventListener('resize', () => {
            if (window.innerWidth < 640 && !isFiltering && canLoop) {
                centerDefaultCard();
            } else {
                updateCoverflow();
            }
        });

        window.syncNowShowingCarouselFilter = function (filtering) {
            isFiltering = filtering;
            beforeClones.forEach((c) => c.classList.toggle('hidden', filtering));
            afterClones.forEach((c) => c.classList.toggle('hidden', filtering));
            if (filtering) {
                carousel.scrollLeft = 0;
                updateCoverflow();
            } else {
                centerDefaultCard();
            }
        };

        centerDefaultCard();
    })();

    // Fetch wide landscape backdrop dari TMDB untuk background Sorotan Hero (versi panjang)
    heroSlides.forEach(async (slide) => {
        const title = (slide.dataset.heroTitle || '').trim();
        const img = slide.querySelector('.hero-backdrop-img');
        if (!title || !img) return;
        try {
            const clean = title.replace(/\s*\([^)]*\)\s*/g, ' ').replace(/\s+/g, ' ').trim();
            const res = await fetch(`https://api.themoviedb.org/3/search/movie?api_key=8b6e9b0f80c1340d69cab7c761dadf27&query=${encodeURIComponent(clean)}`);
            const data = await res.json();
            const match = (data?.results || []).find((m) => m.backdrop_path);
            if (!match?.backdrop_path) return;
            const wideUrl = `https://image.tmdb.org/t/p/w1280${match.backdrop_path}`;
            const pre = new Image();
            pre.onload = () => {
                img.src = wideUrl;
                img.classList.remove('blur-xl', 'opacity-25', 'scale-105');
                img.classList.add('opacity-40', 'sm:opacity-45');
            };
            pre.src = wideUrl;
        } catch (_) {}
    });

    // Live movie search & genre filter
    const searchInput = document.getElementById('movie-search-input');
    const genrePills = document.querySelectorAll('.genre-pill');
    const movieCards = document.querySelectorAll('.movie-card:not([data-carousel-clone])');
    const noMatchEl = document.getElementById('no-movie-match');
    const comingSoonCards = Array.from(document.querySelectorAll('.coming-soon-card'));
    const comingSoonMoreWrap = document.getElementById('coming-soon-more-wrap');
    const btnComingSoonMore = document.getElementById('btn-coming-soon-more');
    let comingSoonLimit = 12;
    let activeGenre = 'all';

    function syncComingSoonPagination(isFiltering) {
        if (!comingSoonCards.length) return;
        comingSoonCards.forEach((card, idx) => {
            if (isFiltering) {
                card.classList.remove('sm:hidden');
            } else {
                card.classList.toggle('sm:hidden', idx >= comingSoonLimit);
            }
        });
        if (comingSoonMoreWrap && btnComingSoonMore) {
            const remaining = Math.max(0, comingSoonCards.length - comingSoonLimit);
            if (isFiltering || remaining === 0) {
                comingSoonMoreWrap.classList.add('sm:hidden');
            } else {
                comingSoonMoreWrap.classList.remove('sm:hidden');
                btnComingSoonMore.textContent = `Lihat Lebih Lanjut (+${Math.min(12, remaining)} Film)`;
            }
        }
    }

    btnComingSoonMore?.addEventListener('click', () => {
        comingSoonLimit += 12;
        syncComingSoonPagination(false);
    });

    function filterMovies() {
        const query = (searchInput?.value || '').trim().toLowerCase();
        const isFiltering = Boolean(query) || activeGenre !== 'all';
        syncComingSoonPagination(isFiltering);

        let visibleCount = 0;

        movieCards.forEach(card => {
            const title = card.dataset.title || '';
            const genre = card.dataset.genre || '';
            const matchesSearch = !query || title.includes(query) || genre.includes(query);
            const matchesGenre = activeGenre === 'all' || genre.includes(activeGenre);
            const show = matchesSearch && matchesGenre;
            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        if (noMatchEl && movieCards.length > 0) {
            noMatchEl.classList.toggle('hidden', visibleCount > 0);
        }

        window.syncNowShowingCarouselFilter?.(isFiltering);
    }

    searchInput?.addEventListener('input', filterMovies);

    genrePills.forEach(pill => {
        pill.addEventListener('click', () => {
            activeGenre = pill.dataset.genre;
            genrePills.forEach(p => {
                const isSelected = p === pill;
                p.classList.toggle('bg-gold', isSelected);
                p.classList.toggle('text-black', isSelected);
                p.classList.toggle('font-semibold', isSelected);
                p.classList.toggle('bg-elevated', !isSelected);
                p.classList.toggle('border', !isSelected);
                p.classList.toggle('border-borderdark', !isSelected);
                p.classList.toggle('text-secondarytext', !isSelected);
            });
            filterMovies();
        });
    });

    // --- Modal detail studio (klik box studio -> tampilkan detail VIP/Regular/dll) ---
    (function () {
        const modal = document.getElementById('studio-modal');
        const titleEl = document.getElementById('studio-modal-title');
        const bodyEl = document.getElementById('studio-modal-body');
        if (!modal || !titleEl || !bodyEl) return;

        const openModal = (studioId, studioName) => {
            const tpl = document.getElementById('studio-tpl-' + studioId);
            if (!tpl) return;
            titleEl.textContent = studioName;
            bodyEl.innerHTML = '';
            bodyEl.appendChild(tpl.content.cloneNode(true));
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        };

        const closeModal = () => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        };

        document.querySelectorAll('.studio-card').forEach((card) => {
            card.addEventListener('click', () => {
                const nameEl = card.querySelector('h3');
                openModal(card.dataset.studioId, nameEl ? nameEl.textContent.trim() : 'Detail Studio');
            });
        });

        modal.querySelectorAll('[data-studio-close]').forEach((el) => {
            el.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
        });
    })();
</script>
@endpush
