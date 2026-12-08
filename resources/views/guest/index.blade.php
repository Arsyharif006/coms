@extends('guest.layout')
@section('title', 'Cek Tiket & Peta Kursi — COMS Luxury Cinema')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 pb-10">

    {{-- ============ HEADER & FORM CARI TIKET ============ --}}
    <section class="pt-6 sm:pt-10 pb-6 border-b border-borderdark/80 print:hidden">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 text-gold text-[10px] sm:text-xs tracking-[0.2em] sm:tracking-[0.25em] uppercase font-semibold mb-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                </svg>
                <span>E-Ticket &amp; Studio Seat Tracker</span>
            </div>
            <h1 class="text-2xl sm:text-4xl font-bold tracking-tight">Cek Tiket &amp; Peta Kursi</h1>
            <p class="text-xs sm:text-sm text-secondarytext mt-2 leading-relaxed">
                Masukkan nomor transaksi pada struk Anda untuk melihat detail e-ticket serta denah kursi studio — termasuk kursi yang sudah penuh terjual.
            </p>
        </div>

        <form method="GET" action="{{ route('guest.index') }}" class="mt-5 sm:mt-6 flex flex-col sm:flex-row gap-2.5 sm:gap-3 max-w-2xl">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-gold absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input name="code" value="{{ $code }}" placeholder="No. Transaksi: TRX-..."
                       class="lux-input !pl-10 !py-2.5 sm:!py-3 text-xs sm:text-sm font-mono uppercase bg-elevated" autocomplete="off" spellcheck="false">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-gold flex-1 sm:flex-none !py-2.5 sm:!py-3 !px-6 sm:!px-7 text-xs sm:text-sm shrink-0">Lacak Tiket</button>
                @if($code)
                <a href="{{ route('guest.index') }}" class="btn-dark !py-2.5 sm:!py-3 !px-4 sm:!px-5 text-xs sm:text-sm shrink-0">Reset</a>
                @endif
            </div>
        </form>

        @if($notFound)
        <div class="mt-5 bg-dangerx/10 border border-dangerx/30 text-dangerx text-sm rounded-xl p-4 max-w-2xl flex items-start gap-3">
            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="font-semibold">Transaksi tidak ditemukan</p>
                <p class="text-xs text-dangerx/80 mt-0.5">Kode <b class="font-mono">{{ $code }}</b> tidak terdaftar. Pastikan penulisan sesuai dengan yang tertera pada struk Anda.</p>
            </div>
        </div>
        @endif
    </section>

    @if($sale)
    @php
        $allSeatsFlat = $seatGroups->flatten();
        $activeSeatsCount = $allSeatsFlat->where('is_active', true)->count();
        $soldSeatsCount = count(array_unique($soldCodes));
        $availableSeatsCount = max(0, $activeSeatsCount - $soldSeatsCount);
    @endphp

    {{-- ============ HASIL: PETA KURSI & E-TICKET ============ --}}
    <section class="mt-8 grid lg:grid-cols-[1fr,390px] gap-7 items-start">

        {{-- KOLOM KIRI: DENAH KURSI STUDIO (CINÉPOLIS / XXI STYLE) --}}
        <div class="lux-card p-4 sm:p-7 overflow-hidden">
            {{-- Header Studio --}}
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-3 pb-4 sm:pb-5 border-b border-borderdark">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[10px] font-bold uppercase tracking-widest px-2 py-0.5 rounded bg-gold/15 text-gold border border-gold/30">
                            {{ $sale->showtime->studio->studio_type ?? 'Studio' }}
                        </span>
                        <h2 class="font-bold text-base sm:text-lg text-primarytext">{{ $sale->showtime->studio->name ?? '-' }}</h2>
                    </div>
                    <p class="text-[11px] sm:text-xs text-secondarytext mt-1">
                        {{ $sale->showtime->movie->title ?? '-' }} •
                        {{ $sale->showtime->showtime_date?->translatedFormat('d M Y') }} •
                        <span class="font-mono text-gold">{{ $sale->showtime->time_range ?? '' }}</span>
                    </p>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-2 flex-wrap">
                    @if($seatGroups->count())
                    <div class="inline-flex rounded-lg bg-elevated p-1 border border-borderdark">
                        <button type="button" id="btn-mode-2d"
                                class="px-2.5 sm:px-3 py-1.5 rounded-md text-[11px] sm:text-xs font-semibold bg-gold text-black transition">
                            Denah 2D
                        </button>
                        <button type="button" id="btn-mode-3d"
                                class="px-2.5 sm:px-3 py-1.5 rounded-md text-[11px] sm:text-xs font-semibold text-secondarytext hover:text-gold transition inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9"/>
                            </svg>
                            <span>Tur 3D</span>
                        </button>
                    </div>
                    @endif
                    <span class="text-[11px] sm:text-xs font-bold px-2.5 sm:px-3 py-1.5 rounded-lg border {{ $sale->status === 'paid' ? 'bg-successx/15 text-successx border-successx/30' : 'bg-dangerx/15 text-dangerx border-dangerx/30' }}">
                        {{ $sale->status === 'paid' ? 'LUNAS' : strtoupper($sale->status) }}
                    </span>
                </div>
            </div>

            {{-- Ringkasan Kapasitas Kursi --}}
            @if($seatGroups->count())
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 my-5">
                <div class="rounded-xl bg-elevated/80 border border-borderdark px-3.5 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-muted">Total Kursi</p>
                    <p class="text-lg font-bold font-mono text-primarytext mt-0.5">{{ $activeSeatsCount }}</p>
                </div>
                <div class="rounded-xl bg-gold/10 border border-gold/30 px-3.5 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-gold">Kursi Anda</p>
                    <p class="text-lg font-bold font-mono text-gold mt-0.5">{{ count($myCodes) }}</p>
                </div>
                <div class="rounded-xl bg-dangerx/10 border border-dangerx/30 px-3.5 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-dangerx">Sudah Penuh</p>
                    <p class="text-lg font-bold font-mono text-dangerx mt-0.5">{{ $soldSeatsCount }}</p>
                </div>
                <div class="rounded-xl bg-successx/10 border border-successx/30 px-3.5 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-successx">Tersedia</p>
                    <p class="text-lg font-bold font-mono text-successx mt-0.5">{{ $availableSeatsCount }}</p>
                </div>
            </div>

            {{-- WRAPPER DENAH 2D --}}
            <div id="seat-map-2d">
                {{-- Layar Bioskop Melengkung --}}
                <div class="mt-6 mb-8 text-center">
                    <div class="mx-auto w-4/5 max-w-md h-2 rounded-t-full bg-gradient-to-r from-transparent via-gold to-transparent shadow-[0_6px_24px_rgba(212,175,101,0.45)]"></div>
                    <p class="text-[10px] tracking-[0.45em] text-muted uppercase mt-2.5 font-semibold">Layar Bioskop</p>
                </div>

                {{-- Grid Kursi (Terbelah 2 sayap dengan jalan lorong di tengah seperti 3D) --}}
                <div class="space-y-2 flex flex-col items-center overflow-x-auto pb-3">
                    @foreach($seatGroups as $row => $seats)
                    @php
                        $halfIdx = (int) ceil($seats->count() / 2);
                    @endphp
                    <div class="flex items-center gap-1 sm:gap-2">
                        <span class="w-4 sm:w-5 text-center text-[10px] sm:text-xs font-bold text-gold shrink-0">{{ $row }}</span>

                        <div class="flex items-center gap-1 sm:gap-1.5">
                            @foreach($seats->values() as $sIdx => $st)
                                @if($sIdx === $halfIdx)
                                    <span class="w-4 sm:w-7 shrink-0" aria-hidden="true"></span>
                                @endif
                                @php
                                    $isMine = in_array($st->seat_code, $myCodes);
                                    $isSold = !$isMine && in_array($st->seat_code, $soldCodes);
                                    $off = !$st->is_active;
                                @endphp
                                <div title="{{ $st->seat_code }} — {{ $isMine ? 'Kursi Anda' : ($isSold ? 'Sudah Terjual / Penuh' : ($off ? 'Nonaktif' : 'Tersedia')) }}"
                                     class="w-7 h-7 sm:w-9 sm:h-9 rounded-t-lg rounded-b-sm text-[10px] sm:text-[11px] font-bold flex flex-col items-center justify-center relative select-none transition
                                     {{ $isMine
                                         ? 'bg-gold text-black shadow-lg shadow-gold/30 ring-2 ring-gold-light/70'
                                         : ($isSold
                                             ? 'bg-dangerx/20 text-dangerx border border-dangerx/40'
                                             : ($off
                                                 ? 'bg-base/60 text-muted/40 border border-borderdark/40 line-through'
                                                 : 'bg-elevated border border-successx/40 text-successx hover:border-successx')) }}">
                                    <span>{{ $st->seat_number }}</span>
                                    <span class="w-3 sm:w-4 h-0.5 rounded-full mt-0.5 {{ $isMine ? 'bg-black/40' : ($isSold ? 'bg-dangerx/50' : ($off ? 'bg-transparent' : 'bg-successx/40')) }}"></span>
                                </div>
                            @endforeach
                        </div>

                        <span class="w-4 sm:w-5 text-center text-[10px] sm:text-xs font-bold text-gold shrink-0">{{ $row }}</span>
                    </div>
                    @endforeach
                </div>

                {{-- Legenda --}}
                <div class="flex flex-wrap justify-center gap-x-6 gap-y-2.5 mt-6 pt-5 border-t border-borderdark text-xs text-secondarytext">
                    <span class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-t-md rounded-b-sm bg-gold inline-block shadow shadow-gold/30"></span>
                        <span>Kursi Anda</span>
                    </span>
                    <span class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-t-md rounded-b-sm bg-dangerx/25 border border-dangerx/50 inline-block"></span>
                        <span>Sudah Penuh / Terjual</span>
                    </span>
                    <span class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-t-md rounded-b-sm bg-elevated border border-successx/50 inline-block"></span>
                        <span>Tersedia</span>
                    </span>
                    <span class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-t-md rounded-b-sm bg-base border border-borderdark opacity-50 inline-block"></span>
                        <span>Nonaktif</span>
                    </span>
                </div>
            </div>

            {{-- WRAPPER TUR 3D FIRST-PERSON --}}
            <div id="seat-map-3d" class="hidden space-y-3 sm:space-y-4">
                <div id="cinema-3d-stage" class="flex flex-col gap-3 bg-card rounded-xl">
                    {{-- Kontrol Lokasi & Tur Otomatis --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-elevated/80 border border-borderdark rounded-xl p-2.5 sm:p-3">
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 w-full sm:w-auto">
                            <button type="button" onclick="window.comsCinema3D?.startAutoTour()"
                                    class="px-2.5 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs font-bold bg-gold text-black hover:bg-gold-dark transition shrink-0">
                                ▶ Tur Otomatis
                            </button>
                            <button type="button" onclick="window.comsCinema3D?.goTo('lobby')" class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs bg-card border border-borderdark text-secondarytext hover:text-gold transition shrink-0">1. Loket</button>
                            <button type="button" onclick="window.comsCinema3D?.goTo('corridor')" class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs bg-card border border-borderdark text-secondarytext hover:text-gold transition shrink-0">2. Koridor</button>
                            <button type="button" onclick="window.comsCinema3D?.goTo('auditorium')" class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs bg-card border border-borderdark text-secondarytext hover:text-gold transition shrink-0">3. Studio</button>
                            <button type="button" onclick="window.comsCinema3D?.goTo('mySeat')" class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs bg-gold/15 border border-gold/40 text-gold font-semibold hover:bg-gold hover:text-black transition shrink-0">4. Duduk di Kursi</button>
                        </div>
                        <div class="flex items-center gap-1.5 w-full sm:w-auto justify-end">
                            <button type="button" onclick="window.comsCinema3D?.playTrailer()"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] bg-card border border-gold/40 text-gold font-semibold hover:bg-gold hover:text-black transition">
                                ▶ Trailer
                            </button>
                            <button type="button" id="btn-3d-fullscreen"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] bg-gold/15 border border-gold/40 text-gold font-semibold hover:bg-gold hover:text-black transition">
                                ⛶ Fullscreen Landscape
                            </button>
                            <button type="button" onclick="window.comsCinema3D?.requestPointerLock()"
                                    class="hidden sm:inline-block px-2.5 py-1.5 rounded-lg text-[11px] bg-card border border-borderdark text-secondarytext hover:text-primarytext transition">
                                Mode FPS
                            </button>
                        </div>
                    </div>

                    {{-- Canvas 3D --}}
                    <div id="cinema-3d-viewport" class="relative rounded-xl overflow-hidden border border-gold/30 bg-[#070709] flex-1 min-h-0">
                        <div id="cinema-3d-canvas" class="w-full h-[360px] sm:h-[520px] cursor-grab active:cursor-grabbing touch-none"></div>

                        {{-- Zone HUD --}}
                        <div class="absolute top-3 left-3 pointer-events-none">
                            <span id="cinema-3d-zone" class="text-[10px] sm:text-[11px] font-semibold px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg bg-black/75 border border-gold/30 text-gold backdrop-blur-md">
                                Lobby &amp; Loket Tiket
                            </span>
                        </div>

                        {{-- Exit Fullscreen button (visible when fullscreen) --}}
                        <button type="button" id="btn-3d-exit-fs"
                                class="hidden absolute top-3 right-3 px-3 py-1.5 rounded-lg text-xs font-bold bg-black/80 border border-gold/40 text-gold backdrop-blur-md">
                            ✕ Keluar Fullscreen
                        </button>

                        {{-- Crosshair --}}
                        <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-gold/70 ring-2 ring-black/40"></span>
                        </div>

                        {{-- Touch / Fullscreen Controls: Analog Joystick (kiri) & Buka/Tutup Pintu icon-only (kanan) --}}
                        <div id="mobile-3d-controls" class="pointer-events-none">
                            {{-- Analog Joystick --}}
                            <div id="mobile-3d-analog"
                                 class="pointer-events-auto absolute bottom-3 left-3 w-28 h-28 rounded-full bg-black/55 border-2 border-gold/55 backdrop-blur-md touch-none select-none z-20 flex items-center justify-center shadow-xl">
                                <div class="absolute inset-2 rounded-full border border-white/10 pointer-events-none"></div>
                                <span class="absolute top-1.5 text-[9px] text-gold/55 font-bold pointer-events-none">▲</span>
                                <span class="absolute bottom-1.5 text-[9px] text-gold/55 font-bold pointer-events-none">▼</span>
                                <span class="absolute left-2 text-[9px] text-gold/55 font-bold pointer-events-none">◀</span>
                                <span class="absolute right-2 text-[9px] text-gold/55 font-bold pointer-events-none">▶</span>
                                <div id="mobile-3d-knob"
                                     class="w-11 h-11 rounded-full bg-gold/90 border-2 border-white/70 shadow-lg pointer-events-none transition-transform duration-75 will-change-transform"></div>
                            </div>

                            {{-- Button Buka / Tutup Pintu (Icon-only) --}}
                            <button type="button" id="btn-3d-door" aria-label="Buka atau tutup pintu" title="Buka / Tutup Pintu"
                                    class="pointer-events-auto absolute bottom-4 right-4 z-20 w-14 h-14 rounded-full bg-black/75 border-2 border-gold/60 text-gold backdrop-blur-md shadow-xl active:scale-95 transition select-none flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 pointer-events-none">
                                    <path d="M13 4h3a2 2 0 0 1 2 2v14"/>
                                    <path d="M2 20h3"/>
                                    <path d="M13 20h9"/>
                                    <path d="M10 12v.01"/>
                                    <path d="M13 4.562v16.157a1 1 0 0 1-1.242.97L5 20V5.562a2 2 0 0 1 1.515-1.94l4-1A2 2 0 0 1 13 4.561Z"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Controls Hint --}}
                        <div class="hidden sm:flex absolute bottom-3 left-1/2 -translate-x-1/2 justify-center items-center pointer-events-none">
                            <span class="text-[10px] px-2.5 py-1 rounded bg-black/70 text-secondarytext backdrop-blur-sm whitespace-nowrap">
                                WASD / Panah: Jalan • Geser Mouse: Lihat Sekeliling • Shift: Lari • ESC: Lepas Kursor
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Legenda 3D --}}
                <div class="flex flex-wrap justify-center gap-x-5 gap-y-2 pt-1 text-[11px] sm:text-xs text-secondarytext">
                    <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-gold inline-block"></span> Kursi Anda (Berpijar Emas)</span>
                    <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-dangerx inline-block"></span> Sudah Penuh / Terjual</span>
                    <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-[#1b3b5a] inline-block"></span> Tersedia</span>
                </div>
            </div>
            @else
            <p class="text-sm text-muted py-10 text-center">Data denah kursi studio tidak tersedia.</p>
            @endif
        </div>

        {{-- KOLOM KANAN: E-TICKET / BOARDING PASS STUB --}}
        <div class="space-y-4">
            <div class="lux-card overflow-hidden border-gold/30">
                {{-- Top Ticket Header --}}
                <div class="p-5 bg-gradient-to-br from-gold/15 via-card to-card border-b border-borderdark">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-[10px] font-bold uppercase tracking-[0.25em] text-gold">COMS E-Ticket</span>
                        <span class="font-mono text-xs text-secondarytext">{{ $sale->transaction_code }}</span>
                    </div>

                    <div class="flex gap-3.5 items-center">
                        @if($sale->showtime?->movie)
                        <img src="{{ $sale->showtime->movie->poster_url }}" alt="{{ $sale->showtime->movie->title }}"
                             class="w-16 h-24 object-cover rounded-lg border border-borderdark shrink-0">
                        @endif
                        <div class="min-w-0">
                            <h3 class="font-bold text-base text-primarytext leading-snug">
                                {{ $sale->showtime->movie->title ?? '-' }}
                            </h3>
                            <p class="text-xs text-muted mt-1">
                                {{ $sale->showtime->movie->genre ?? '' }}
                                @if($sale->showtime?->movie?->age_rating) • {{ $sale->showtime->movie->age_rating }} @endif
                            </p>
                            <p class="text-xs text-gold font-semibold mt-2">
                                {{ $sale->showtime->studio->name ?? '-' }} ({{ $sale->showtime->studio->studio_type ?? '-' }})
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Kursi Anda Highlight --}}
                <div class="p-5 bg-[#141418]">
                    <div class="grid grid-cols-2 gap-3 text-xs mb-4">
                        <div>
                            <p class="text-muted uppercase tracking-wider text-[10px]">Tanggal</p>
                            <p class="font-semibold text-primarytext mt-0.5">{{ $sale->showtime->showtime_date?->translatedFormat('d M Y') ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-muted uppercase tracking-wider text-[10px]">Jam Tayang</p>
                            <p class="font-mono font-semibold text-gold mt-0.5">{{ $sale->showtime->time_range ?? '-' }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-[10px] uppercase tracking-wider text-muted mb-2">Kursi Anda ({{ $sale->total_seats }} Tiket)</p>
                        @if(count($myCodes))
                        <div class="flex flex-wrap gap-2">
                            @foreach($myCodes as $seat)
                            <span class="px-3.5 py-1.5 rounded-lg bg-gold text-black font-bold text-sm font-mono shadow shadow-gold/20">
                                {{ $seat }}
                            </span>
                            @endforeach
                        </div>
                        @else
                        <p class="text-xs text-muted">Tidak ada data kursi.</p>
                        @endif
                    </div>
                </div>

                {{-- Perforated Divider --}}
                <div class="relative flex items-center justify-between bg-[#141418]">
                    <span class="w-4 h-8 rounded-r-full bg-[#0B0B0D] border-r border-y border-borderdark -ml-px"></span>
                    <div class="flex-1 border-t-2 border-dashed border-borderdark mx-2"></div>
                    <span class="w-4 h-8 rounded-l-full bg-[#0B0B0D] border-l border-y border-borderdark -mr-px"></span>
                </div>

                {{-- Bottom Transaction Details --}}
                <div class="p-5 space-y-2.5 text-xs bg-[#141418]">
                    <div class="flex justify-between gap-3">
                        <span class="text-muted">Pelanggan</span>
                        <span class="font-semibold text-primarytext">{{ $sale->customer_name ?: 'Walk-in' }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-muted">Metode Bayar</span>
                        <span class="font-semibold text-primarytext uppercase">{{ $sale->payment_method }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-muted">Waktu Bayar</span>
                        <span class="font-semibold text-primarytext">{{ $sale->paid_at?->format('d M Y H:i') ?? '-' }}</span>
                    </div>

                    <div class="pt-3 mt-3 border-t border-borderdark flex justify-between items-center">
                        <span class="text-secondarytext font-medium">Total Pembayaran</span>
                        <span class="text-gold text-xl font-bold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
                    </div>

                    @if($sale->details->count())
                    <div class="pt-3 mt-3 border-t border-borderdark">
                        <p class="text-[10px] text-muted uppercase tracking-wider mb-2">Kode Tiket Satuan</p>
                        <div class="space-y-1.5">
                            @foreach($sale->details as $d)
                            <div class="flex justify-between items-center bg-elevated rounded-lg px-3 py-2 border border-borderdark/60">
                                <span class="font-mono text-gold text-[11px]">{{ $d->ticket_code }}</span>
                                <span class="font-bold text-primarytext">{{ $d->seat->seat_code ?? '-' }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <div class="flex">
                <a href="{{ route('guest.home') }}" class="btn-dark w-full text-center !py-2.5 text-xs">← Kembali ke Daftar Film</a>
            </div>
        </div>
    </section>

    @elseif(!$notFound && !$code)
    {{-- ============ KEADAAN AWAL ============ --}}
    <section class="mt-10 grid md:grid-cols-3 gap-5 max-w-5xl">
        <div class="md:col-span-2 lux-card p-8 sm:p-10 flex flex-col justify-center">
            <div class="w-12 h-12 rounded-xl bg-gold/15 border border-gold/30 flex items-center justify-center mb-4">
                <svg class="w-6 h-6 text-gold" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                </svg>
            </div>
            <h2 class="text-xl font-bold">Lacak Transaksi &amp; Kondisi Kursi Studio</h2>
            <p class="text-sm text-secondarytext mt-2 leading-relaxed">
                Gunakan nomor transaksi yang tercetak di bagian atas struk Anda (format: <b class="font-mono text-gold">TRX-YYYYMMDD-XXXXXX</b>) pada kolom pencarian di atas.
            </p>
            <div class="mt-6">
                <a href="{{ route('guest.home') }}" class="btn-dark !py-2.5 !px-6 text-xs">← Kembali ke Daftar Film</a>
            </div>
        </div>

        <div class="lux-card p-6 bg-elevated/40 space-y-4">
            <p class="text-xs font-bold uppercase tracking-widest text-gold">Yang Bisa Anda Lihat</p>
            <ul class="space-y-3 text-xs text-secondarytext">
                <li class="flex items-start gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-gold mt-1.5 shrink-0"></span>
                    <span>Posisi <strong class="text-primarytext">kursi Anda</strong> yang ditandai warna emas pada denah studio.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-dangerx mt-1.5 shrink-0"></span>
                    <span>Kursi yang <strong class="text-primarytext">sudah penuh / terjual</strong> pada jadwal tayang tersebut.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-successx mt-1.5 shrink-0"></span>
                    <span>Sisa kursi yang masih tersedia serta detail e-ticket lengkap.</span>
                </li>
            </ul>
        </div>
    </section>
    @endif
</div>
@endsection

@if($sale && $seatGroups->count())
@php
    $cinemaConfigData = [
        'studios' => $studios ?? [],
        'nowShowingMovies' => $nowShowingMovies ?? [],
        'targetStudioId' => $sale->showtime->studio_id ?? null,
        'targetStudioName' => $sale->showtime->studio->name ?? 'Studio',
        'movieTitle' => $sale->showtime->movie->title ?? 'Now Showing',
        'showtimeText' => ($sale->showtime->showtime_date?->format('d M Y') ?? '') . ' • ' . ($sale->showtime->time_range ?? ''),
        'seatGroups' => $seatGroups->toArray(),
        'soldCodes' => array_values($soldCodes),
        'myCodes' => array_values($myCodes),
    ];
@endphp
@push('scripts')
@vite(['resources/js/cinema-3d.js'])
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn2d = document.getElementById('btn-mode-2d');
        const btn3d = document.getElementById('btn-mode-3d');
        const panel2d = document.getElementById('seat-map-2d');
        const panel3d = document.getElementById('seat-map-3d');
        const stage3d = document.getElementById('cinema-3d-stage');
        const canvasHost = document.getElementById('cinema-3d-canvas');
        const zoneLabel = document.getElementById('cinema-3d-zone');
        const btnFs = document.getElementById('btn-3d-fullscreen');
        const btnExitFs = document.getElementById('btn-3d-exit-fs');
        const mobileControls = document.getElementById('mobile-3d-controls');
        const analogBase = document.getElementById('mobile-3d-analog');
        const analogKnob = document.getElementById('mobile-3d-knob');
        const btnDoor = document.getElementById('btn-3d-door');

        const cinemaConfig = @json($cinemaConfigData);

        function applyFullscreenUi(active) {
            if (!stage3d || !canvasHost) return;
            stage3d.classList.toggle('fixed', active);
            stage3d.classList.toggle('inset-0', active);
            stage3d.classList.toggle('z-50', active);
            stage3d.classList.toggle('p-2', active);
            stage3d.classList.toggle('bg-[#070709]', active);
            stage3d.classList.toggle('overflow-hidden', active);
            canvasHost.classList.toggle('h-[360px]', !active);
            canvasHost.classList.toggle('sm:h-[520px]', !active);
            canvasHost.classList.toggle('h-full', active);
            btnExitFs?.classList.toggle('hidden', !active);
            mobileControls?.classList.remove('hidden');
            setTimeout(() => window.comsCinema3D?.resize(), 120);
            setTimeout(() => window.comsCinema3D?.resize(), 360);
        }

        async function enterFullscreenLandscape() {
            if (!stage3d) return;
            try {
                if (stage3d.requestFullscreen) {
                    await stage3d.requestFullscreen();
                } else if (stage3d.webkitRequestFullscreen) {
                    stage3d.webkitRequestFullscreen();
                }
                if (screen.orientation?.lock) {
                    await screen.orientation.lock('landscape').catch(() => {});
                }
            } catch (_) {
                // Fallback CSS fullscreen
            }
            applyFullscreenUi(true);
        }

        async function exitFullscreenLandscape() {
            try {
                if (document.fullscreenElement) {
                    await document.exitFullscreen();
                }
                if (screen.orientation?.unlock) {
                    screen.orientation.unlock();
                }
            } catch (_) {}
            applyFullscreenUi(false);
        }

        const onFsChange = () => {
            const isFs = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            applyFullscreenUi(isFs);
            if (!isFs && screen.orientation?.unlock) {
                try { screen.orientation.unlock(); } catch (_) {}
            }
        };
        document.addEventListener('fullscreenchange', onFsChange);
        document.addEventListener('webkitfullscreenchange', onFsChange);

        btnFs?.addEventListener('click', enterFullscreenLandscape);
        btnExitFs?.addEventListener('click', exitFullscreenLandscape);

        function setMode(mode) {
            const is3d = mode === '3d';
            panel2d?.classList.toggle('hidden', is3d);
            panel3d?.classList.toggle('hidden', !is3d);

            if (btn2d && btn3d) {
                btn2d.classList.toggle('bg-gold', !is3d);
                btn2d.classList.toggle('text-black', !is3d);
                btn2d.classList.toggle('text-secondarytext', is3d);

                btn3d.classList.toggle('bg-gold', is3d);
                btn3d.classList.toggle('text-black', is3d);
                btn3d.classList.toggle('text-secondarytext', !is3d);
            }

            if (is3d) {
                if (!window.comsCinema3D && window.initCinema3D && canvasHost) {
                    window.comsCinema3D = window.initCinema3D(canvasHost, {
                        ...cinemaConfig,
                        onZoneChange: (label) => {
                            if (zoneLabel) zoneLabel.textContent = label;
                        },
                        onDoorProximity: ({ near, isOpen }) => {
                            if (!btnDoor) return;
                            btnDoor.setAttribute('title', near ? (isOpen ? 'Tutup Pintu' : 'Buka Pintu') : 'Buka / Tutup Pintu');
                            if (near) {
                                btnDoor.classList.add('bg-gold', 'text-black', 'border-white');
                                btnDoor.classList.remove('bg-black/75', 'text-gold', 'border-gold/60');
                            } else {
                                btnDoor.classList.remove('bg-gold', 'text-black', 'border-white');
                                btnDoor.classList.add('bg-black/75', 'text-gold', 'border-gold/60');
                            }
                        },
                    });
                } else {
                    window.comsCinema3D?.resize();
                }

                // Di perangkat mobile, otomatis buka fullscreen landscape saat masuk mode 3D
                if (window.innerWidth < 768) {
                    enterFullscreenLandscape();
                }
            }
        }

        // Analog Joystick (multi-touch + mouse drag) untuk mode portrait, landscape, & fullscreen
        if (analogBase && analogKnob) {
            let analogTouchId = null;
            let analogMouseDown = false;
            const maxRadius = 38;

            const updateAnalogFromClient = (clientX, clientY) => {
                const rect = analogBase.getBoundingClientRect();
                const cx = rect.left + rect.width / 2;
                const cy = rect.top + rect.height / 2;
                let dx = clientX - cx;
                let dy = clientY - cy;
                const dist = Math.hypot(dx, dy);
                if (dist > maxRadius) {
                    dx = (dx / dist) * maxRadius;
                    dy = (dy / dist) * maxRadius;
                }
                analogKnob.style.transform = `translate3d(${dx}px, ${dy}px, 0)`;
                window.comsCinema3D?.setAnalog(dx / maxRadius, -dy / maxRadius);
            };

            const resetAnalog = () => {
                analogTouchId = null;
                analogMouseDown = false;
                analogKnob.style.transform = 'translate3d(0px, 0px, 0)';
                window.comsCinema3D?.setAnalog(0, 0);
            };

            analogBase.addEventListener('touchstart', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (analogTouchId === null && e.changedTouches.length > 0) {
                    const t = e.changedTouches[0];
                    analogTouchId = t.identifier;
                    updateAnalogFromClient(t.clientX, t.clientY);
                }
            }, { passive: false });

            analogBase.addEventListener('touchmove', (e) => {
                e.preventDefault();
                e.stopPropagation();
                for (let i = 0; i < e.changedTouches.length; i++) {
                    const t = e.changedTouches[i];
                    if (t.identifier === analogTouchId) {
                        updateAnalogFromClient(t.clientX, t.clientY);
                        break;
                    }
                }
            }, { passive: false });

            const endAnalogTouch = (e) => {
                for (let i = 0; i < e.changedTouches.length; i++) {
                    if (e.changedTouches[i].identifier === analogTouchId) {
                        resetAnalog();
                        break;
                    }
                }
            };
            analogBase.addEventListener('touchend', endAnalogTouch, { passive: true });
            analogBase.addEventListener('touchcancel', endAnalogTouch, { passive: true });

            analogBase.addEventListener('mousedown', (e) => {
                e.preventDefault();
                e.stopPropagation();
                analogMouseDown = true;
                updateAnalogFromClient(e.clientX, e.clientY);
            });
            window.addEventListener('mousemove', (e) => {
                if (analogMouseDown) updateAnalogFromClient(e.clientX, e.clientY);
            });
            window.addEventListener('mouseup', () => {
                if (analogMouseDown) resetAnalog();
            });
        }

        // Button Buka / Tutup Pintu (mobile / landscape / fullscreen)
        btnDoor?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            window.comsCinema3D?.toggleDoor();
        });
        btnDoor?.addEventListener('touchstart', (e) => {
            e.stopPropagation();
        }, { passive: true });

        btn2d?.addEventListener('click', () => setMode('2d'));
        btn3d?.addEventListener('click', () => setMode('3d'));
    });
</script>
@endpush
@endif
