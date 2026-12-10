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

        {{-- Jam Realtime (WIB) --}}
        <div class="mt-4 flex items-center gap-2 text-xs text-secondarytext">
            <span class="w-2 h-2 rounded-full bg-successx animate-pulse"></span>
            <span class="text-muted uppercase tracking-wider text-[10px]">Waktu Sekarang (WIB)</span>
            <span id="live-clock" class="font-mono font-bold text-gold text-sm">--:--:--</span>
            <span id="live-clock-date" class="text-muted"></span>
        </div>

        @if($notFound)
        <p class="mt-5 text-sm font-medium text-white" style="color: #FFFFFF;">Transaksi yang dicari tidak ada / sudah kadaluarsa.</p>
        @endif
    </section>

    @if($sale && !$expired)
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

            {{-- Masa Berlaku Tiket (realtime) --}}
            @if($sale->status === 'paid')
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold/30 bg-gold/5 px-4 py-3">
                <div class="flex items-center gap-2 text-xs">
                    <svg class="w-4 h-4 text-gold" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-muted uppercase tracking-wider text-[10px]">Berlaku s/d</span>
                    <span class="font-mono font-semibold text-secondarytext" id="valid-until">{{ $sale->showtime->ends_at->format('d M Y H:i') }} WIB</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] uppercase tracking-wider text-muted">Sisa waktu</span>
                    <span class="font-mono font-bold text-gold text-sm" id="valid-countdown">--:--:--</span>
                </div>
            </div>
            @endif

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
                <div class="w-full overflow-x-auto pb-3">
                    <div class="space-y-2 w-max mx-auto px-1">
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
                                     class="w-7 h-7 sm:w-9 sm:h-9 shrink-0 rounded-t-lg rounded-b-sm text-[10px] sm:text-[11px] font-bold flex flex-col items-center justify-center relative select-none transition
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
                <style>
                    /* Mode fullscreen: sembunyikan bar menu (Tur Otomatis / Trailer / FPS) & HUD zona */
                    #cinema-3d-stage.menu-hidden #cinema-3d-toolbar,
                    #cinema-3d-stage.menu-hidden #cinema-3d-zone-hud { display: none; }

                    /* Tombol buka/tutup menu hanya tampil saat fullscreen */
                    #btn-3d-menu { display: none; }
                    #cinema-3d-stage.fs-active #btn-3d-menu { display: flex; }

                    /* Saat menonton trailer: sembunyikan semua tombol kontrol kecuali
                       Berhenti Menonton (bawah) dan X Keluar Fullscreen (atas) */
                    #btn-3d-stop-trailer { display: none; }
                    #cinema-3d-stage.watching #cinema-3d-toolbar,
                    #cinema-3d-stage.watching #cinema-3d-zone-hud,
                    #cinema-3d-stage.watching #btn-3d-menu,
                    #cinema-3d-stage.watching #mobile-3d-controls,
                    #cinema-3d-stage.watching #cinema-3d-crosshair,
                    #cinema-3d-stage.watching #ticket-3d-modal,
                    #cinema-3d-stage.watching #merch-3d-modal,
                    #cinema-3d-stage.watching #cafe-3d-modal,
                    #cinema-3d-stage.watching #phone-3d-modal { display: none !important; }
                    #cinema-3d-stage.watching #btn-3d-stop-trailer { display: flex; }
                    /* Tombol 3D: ikon mewarisi warna teks tombol (palet hitam-emas) */
                    #cinema-3d-viewport button svg { color: inherit; }

                    /* Fullscreen: tampilan edge-to-edge tanpa sisi/padding yang tidak berguna */
                    #cinema-3d-stage.fs-active { gap: 0; border-radius: 0; padding: 0; }
                    #cinema-3d-stage.fs-active #cinema-3d-viewport { border-radius: 0; border: none; }

                    /* Tombol bulat hitam-emas (idle & aktif) */
                    #cinema-3d-viewport .btn-3d-round {
                        background: rgba(12, 12, 14, 0.88) !important;
                        border: 2px solid rgba(212, 175, 101, 0.75) !important;
                        color: #D4AF65 !important;
                        backdrop-filter: blur(6px);
                    }
                    #cinema-3d-viewport .btn-3d-round:hover {
                        background: #D4AF65 !important;
                        color: #0B0B0D !important;
                        border-color: #D4AF65 !important;
                    }
                    #cinema-3d-viewport .btn-3d-round.is-active {
                        background: #D4AF65 !important;
                        color: #0B0B0D !important;
                        border-color: #0B0B0D !important;
                    }

                    #merch-3d-modal > div,
                    #cafe-3d-modal > div,
                    #phone-3d-modal > .phone-shell {
                        max-height: calc(100vh - 2rem);
                        overflow-y: auto;
                    }

                    #phone-3d-modal > .phone-shell {
                        width: min(390px, 92vw);
                        height: min(760px, 88vh);
                        min-height: 300px;
                    }

                    #phone-3d-modal .phone-app-frame,
                    #phone-3d-modal iframe,
                    #phone-3d-modal video {
                        touch-action: pan-y;
                    }

                    @supports (height: 100dvh) {
                        #merch-3d-modal > div,
                        #cafe-3d-modal > div {
                            max-height: calc(100dvh - 2rem);
                        }

                        #phone-3d-modal > .phone-shell {
                            height: min(760px, 88dvh);
                        }
                    }

                    @media (orientation: landscape) and (max-height: 500px) {
                        #cinema-3d-stage #btn-3d-menu {
                            top: calc(env(safe-area-inset-top, 0px) + 0.75rem);
                        }

                        #cinema-3d-stage #btn-3d-exit-fs {
                            top: calc(env(safe-area-inset-top, 0px) + 0.75rem);
                            right: auto;
                            z-index: 30;
                        }

                        #merch-3d-modal,
                        #cafe-3d-modal {
                            align-items: flex-start;
                            overflow-y: auto;
                            padding-top: calc(env(safe-area-inset-top, 0px) + 0.75rem);
                            padding-bottom: calc(env(safe-area-inset-bottom, 0px) + 0.75rem);
                        }

                        #phone-3d-modal > .phone-shell {
                            height: 92vh;
                            max-height: 92vh;
                        }
                    }
                </style>
                <div id="cinema-3d-stage" class="flex flex-col gap-3 bg-card rounded-xl">
                    {{-- Kontrol Tur, Trailer, Mode FPS & Fullscreen --}}
                    <div id="cinema-3d-toolbar" class="flex flex-wrap items-center justify-between gap-2 bg-elevated/80 border border-borderdark rounded-xl p-2.5 sm:p-3">
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="window.comsCinema3D?.startAutoTour()"
                                    class="px-2.5 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs font-bold bg-gold text-black hover:bg-gold-dark transition shrink-0">
                                ▶ Tur Otomatis
                            </button>
                            <button type="button" onclick="window.comsCinema3D?.playTrailer()"
                                    class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs bg-card border border-gold/40 text-gold font-semibold hover:bg-gold hover:text-black transition shrink-0">
                                ▶ Trailer
                            </button>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="window.comsCinema3D?.requestPointerLock()"
                                    class="hidden sm:inline-block px-2.5 py-1.5 rounded-lg text-[11px] bg-card border border-gold/40 text-gold font-semibold hover:bg-gold hover:text-black transition">
                                Mode FPS
                            </button>
                            <button type="button" id="btn-3d-fullscreen" aria-label="Fullscreen Landscape" title="Fullscreen Landscape"
                                        class="p-2 rounded-lg btn-3d-round transition flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                                    <path d="M8 3H5a2 2 0 0 0-2 2v3"/>
                                    <path d="M21 8V5a2 2 0 0 0-2-2h-3"/>
                                    <path d="M3 16v3a2 2 0 0 0 2 2h3"/>
                                    <path d="M16 21h3a2 2 0 0 0 2-2v-3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Canvas 3D --}}
                    <div id="cinema-3d-viewport" class="relative rounded-xl overflow-hidden border border-gold/30 bg-[#070709] flex-1 min-h-0">
                        <div id="cinema-3d-canvas" class="w-full h-[360px] sm:h-[520px] cursor-grab active:cursor-grabbing touch-none"></div>

                        {{-- Zone HUD --}}
                        <div id="cinema-3d-zone-hud" class="absolute top-3 left-3 pointer-events-none">
                            <span id="cinema-3d-zone" class="text-[10px] sm:text-[11px] font-semibold px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg bg-black/75 border border-gold/30 text-gold backdrop-blur-md">
                                Lobby &amp; Loket Tiket
                            </span>
                        </div>

                        {{-- Exit Fullscreen button (visible when fullscreen) --}}
                        <button type="button" id="btn-3d-exit-fs"
                                aria-label="Keluar Fullscreen" title="Keluar Fullscreen"
                                class="hidden absolute top-3 left-1/2 -translate-x-[4.5rem] z-30 w-10 h-10 rounded-full flex items-center justify-center btn-3d-round shadow-xl">
                            <span aria-hidden="true">✕</span>
                        </button>

                        {{-- Tombol Buka/Tutup Menu kontrol (hanya tampil di fullscreen) --}}
                        <button type="button" id="btn-3d-menu" aria-label="Buka / Sembunyikan Menu" title="Buka / Sembunyikan Menu"
                                class="absolute top-3 left-1/2 -translate-x-1/2 z-20 w-10 h-10 rounded-full items-center justify-center btn-3d-round shadow-xl active:scale-95 transition select-none">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 pointer-events-none">
                                <path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>
                            </svg>
                        </button>

                        {{-- Tombol Berhenti Menonton (satu-satunya tombol saat trailer diputar) --}}
                        <button type="button" id="btn-3d-stop-trailer" aria-label="Berhenti Menonton" title="Berhenti Menonton"
                                class="absolute bottom-6 left-1/2 -translate-x-1/2 z-20 w-14 h-14 rounded-full items-center justify-center btn-3d-round shadow-xl active:scale-95 transition select-none">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6 pointer-events-none">
                                <rect x="6" y="6" width="12" height="12" rx="2"/>
                            </svg>
                        </button>

                        {{-- Crosshair --}}
                        <div id="cinema-3d-crosshair" class="absolute inset-0 pointer-events-none flex items-center justify-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-black ring-2 ring-white/60"></span>
                        </div>

                        {{-- Touch / Fullscreen Controls: Analog Joystick (kiri) & Buka/Tutup Pintu icon-only (kanan) --}}
                        <div id="mobile-3d-controls" class="pointer-events-none">
                            {{-- Analog Joystick --}}
                            <div id="mobile-3d-analog"
                                 class="pointer-events-auto absolute bottom-3 left-3 w-28 h-28 rounded-full bg-black/70 border-2 border-gold/60 backdrop-blur-md touch-none select-none z-20 flex items-center justify-center shadow-xl">
                                <div class="absolute inset-2 rounded-full border border-gold/25 pointer-events-none"></div>
                                <span class="absolute top-1.5 text-[9px] text-gold font-bold pointer-events-none">▲</span>
                                <span class="absolute bottom-1.5 text-[9px] text-gold font-bold pointer-events-none">▼</span>
                                <span class="absolute left-2 text-[9px] text-gold font-bold pointer-events-none">◀</span>
                                <span class="absolute right-2 text-[9px] text-gold font-bold pointer-events-none">▶</span>
                                <div id="mobile-3d-knob"
                                     class="w-11 h-11 rounded-full bg-gold border-2 border-black/50 shadow-lg pointer-events-none transition-transform duration-75 will-change-transform"></div>
                            </div>

                            {{-- Button Makanan / Popcorn (Icon-only, muncul setelah beli di kasir F&B) --}}
                            <button type="button" id="btn-3d-popcorn" aria-label="Pegang Popcorn" title="Pegang / Simpan Popcorn"
                                    class="hidden pointer-events-auto absolute bottom-4 right-20 z-20 w-14 h-14 rounded-full btn-3d-round shadow-xl active:scale-95 transition select-none flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 pointer-events-none">
                                    <path d="M18 8a2 2 0 0 0 0-4 2 2 0 0 0-4 0 2 2 0 0 0-4 0 2 2 0 0 0-4 0 2 2 0 0 0 0 4"/>
                                    <path d="M10 22 9 8"/>
                                    <path d="m14 22 1-14"/>
                                    <path d="M20 8c.5 0 .9.4.8 1l-2.6 12c-.1.5-.7 1-1.2 1H7c-.6 0-1.1-.4-1.2-1L3.2 9c-.1-.6.3-1 .8-1Z"/>
                                </svg>
                            </button>

                            <button type="button" id="btn-3d-drink" aria-label="Pegang Minuman" title="Pegang / Simpan Minuman"
                                    class="hidden pointer-events-auto absolute bottom-20 right-20 z-20 w-14 h-14 rounded-full btn-3d-round shadow-xl active:scale-95 transition select-none flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 pointer-events-none">
                                    <path d="M5 4h14l-1.5 17h-11L5 4Z"/>
                                    <path d="M7 8h10M11 4V2h2v2"/>
                                </svg>
                            </button>

                            <button type="button" id="btn-3d-charge" aria-label="Colok Kabel Cas" title="Colok / Cabut Kabel Cas"
                                    class="hidden pointer-events-auto absolute bottom-36 right-4 z-20 w-14 h-14 rounded-full btn-3d-round shadow-xl active:scale-95 transition select-none flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 pointer-events-none">
                                    <path d="M8 7v5M16 7v5M6 12h12v2a6 6 0 0 1-6 6v2"/>
                                    <path d="M9 3v4M15 3v4"/>
                                </svg>
                            </button>

                            <button type="button" id="btn-3d-phone" aria-label="Main HP" title="Buka HP"
                                    class="hidden pointer-events-auto absolute bottom-36 right-20 z-20 w-14 h-14 rounded-full btn-3d-round shadow-xl active:scale-95 transition select-none flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 pointer-events-none">
                                    <rect x="6" y="2.5" width="12" height="19" rx="2"/>
                                    <path d="M10 5h4M11 18.5h2"/>
                                </svg>
                            </button>

                            {{-- Button Lihat Tiket (Icon-only, muncul setelah tanya tiket ke kasir) --}}
                            <button type="button" id="btn-3d-ticket" aria-label="Lihat Tiket" title="Lihat Tiket"
                                    class="hidden pointer-events-auto absolute bottom-20 right-4 z-20 w-14 h-14 rounded-full btn-3d-round shadow-xl active:scale-95 transition select-none flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 pointer-events-none">
                                    <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/>
                                    <path d="M13 5v2"/>
                                    <path d="M13 17v2"/>
                                    <path d="M13 11v2"/>
                                </svg>
                            </button>

                            {{-- Button Interaksi (Kasir, Pintu & Layar Trailer) --}}
                            <button type="button" id="btn-3d-interact" aria-label="Interaksi" title="Interaksi"
                                    class="pointer-events-auto absolute bottom-4 right-4 z-20 w-14 h-14 rounded-full btn-3d-round shadow-xl active:scale-95 transition select-none flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 pointer-events-none">
                                    <path d="M18 11V6a2 2 0 0 0-2-2a2 2 0 0 0-2 2"/>
                                    <path d="M14 10V4a2 2 0 0 0-2-2a2 2 0 0 0-2 2v2"/>
                                    <path d="M10 10.5V6a2 2 0 0 0-2-2a2 2 0 0 0-2 2v8"/>
                                    <path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Popup Tiket Ala Print Admin dengan Animasi Buka Peta dari Tangan --}}
                        @php
                            $pMovieTitle = $sale->showtime->movie->title ?? '-';
                            $pStudioName = $sale->showtime->studio->name ?? '-';
                            preg_match('/\d+/', $pStudioName, $pStudioMatch);
                            $pStudioNum = $pStudioMatch[0] ?? strtoupper(substr($pStudioName, 0, 2));
                            $pShowDate = $sale->showtime->showtime_date;
                            $pDateShort = $pShowDate ? $pShowDate->format('D, d M') : '-';
                            $pDateFull = $pShowDate ? $pShowDate->format('d M Y') : '-';
                            $pStartTime = $sale->showtime->start_time ? substr($sale->showtime->start_time, 0, 5) : '-';
                            $pUnitPrice = $sale->total_seats > 0 ? ($sale->total_amount / $sale->total_seats) : 0;
                            $pItems = $sale->details->count()
                                ? $sale->details->map(fn ($d) => [
                                    'row' => $d->seat->row ?? preg_replace('/\d+/', '', $d->seat->seat_code ?? ''),
                                    'num' => $d->seat->seat_number ?? preg_replace('/\D+/', '', $d->seat->seat_code ?? ''),
                                    'price' => $d->price,
                                    'ticket_code' => $d->ticket_code,
                                ])
                                : collect($sale->seats_snapshot ?? [])->map(fn ($c, $idx) => [
                                    'row' => preg_replace('/\d+/', '', $c),
                                    'num' => preg_replace('/\D+/', '', $c),
                                    'price' => $pUnitPrice,
                                    'ticket_code' => $sale->transaction_code . '-' . ($idx + 1),
                                ]);
                        @endphp
                        <div id="ticket-3d-modal"
                             class="coms-ticket-overlay hidden absolute inset-0 z-30 bg-black/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
                            <div class="coms-ticket-sheet w-full max-w-lg max-h-full flex flex-col">
                                <div class="overflow-y-auto space-y-3 pr-1 max-h-[75vh]">
                                    @foreach($pItems as $pItem)
                                    <div class="coms-print-ticket rounded-sm">
                                        <div class="stub">
                                            <div>
                                                <div style="font-family:Georgia,serif;font-size:11px;font-weight:700;letter-spacing:0.08em;text-align:center;border-bottom:1px solid #BFB6A6;padding-bottom:4px;margin-bottom:6px;">COMS XXI</div>
                                                <div style="font-family:Arial,sans-serif;font-weight:800;font-size:10.5px;text-transform:uppercase;margin-bottom:4px;">{{ $pMovieTitle }}</div>
                                                <div>Date: <b>{{ $pDateFull }}</b></div>
                                                <div>Time: <b>{{ $pStartTime }}</b></div>
                                                <div style="margin-top:2px;">Row: <b>{{ $pItem['row'] }}</b> &nbsp; Seat: <b>{{ $pItem['num'] }}</b></div>
                                                <div>Studio: <b>{{ $pStudioName }}</b></div>
                                                <div>Price: <b>Rp {{ number_format($pItem['price'], 0, ',', '.') }}</b></div>
                                                <div style="font-size:8.5px;margin-top:2px;">INCL. TAX</div>
                                            </div>
                                            <div style="margin-top:6px;padding-top:4px;border-top:1px dotted #BEB5A5;font-size:8.5px;color:#444;">
                                                {{ $pItem['ticket_code'] }}
                                            </div>
                                        </div>
                                        <div class="main">
                                            <div>
                                                <div style="font-family:Georgia,serif;font-size:16px;font-weight:700;letter-spacing:0.12em;text-align:center;border-bottom:1px solid #BFB6A6;padding-bottom:4px;margin-bottom:7px;">COMS CINEMA XXI</div>
                                                <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:8px;">
                                                    <div style="font-size:11px;line-height:1.5;flex:1;">
                                                        <div style="font-family:Arial,sans-serif;font-size:13.5px;font-weight:800;text-transform:uppercase;margin-bottom:5px;">{{ $pMovieTitle }}</div>
                                                        <div>DATE: <b>{{ $pDateShort }}</b></div>
                                                        <div>TIME: <b>{{ $pStartTime }}</b></div>
                                                        <div style="margin-top:3px;font-size:12px;">ROW: <b>{{ $pItem['row'] }}</b> &nbsp;&nbsp; SEAT: <b>{{ $pItem['num'] }}</b></div>
                                                        <div style="margin-top:3px;">Price: <b>Rp {{ number_format($pItem['price'], 0, ',', '.') }}</b></div>
                                                        <div style="font-size:9px;">INCL. TAX</div>
                                                    </div>
                                                    <div style="font-family:Arial,sans-serif;font-size:48px;font-weight:900;line-height:0.9;color:#141414;padding-left:4px;">{{ $pStudioNum }}</div>
                                                </div>
                                            </div>
                                            <div style="margin-top:7px;padding-top:4px;border-top:1px dotted #BEB5A5;font-size:9px;color:#444;display:flex;justify-content:space-between;gap:6px;">
                                                <span>{{ $pItem['ticket_code'] }}</span>
                                                <span>{{ $sale->transaction_code }} • {{ strtoupper($sale->payment_method) }}</span>
                                            </div>
                                        </div>

                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div id="merch-3d-modal" class="hidden absolute inset-0 z-40 bg-black/85 backdrop-blur-sm p-4 sm:p-8 items-center justify-center">
                            <div class="w-full max-w-2xl rounded-2xl border border-gold/40 bg-[#111114] p-5 sm:p-7 shadow-2xl">
                                <div id="merch-modal-header" class="flex items-start justify-between gap-4 mb-5">
                                    <div>
                                        <p class="text-[10px] uppercase tracking-[0.25em] text-gold">Movie Merch</p>
                                        <h3 class="text-xl font-bold mt-1">Pilih merchandise</h3>
                                        <p class="text-xs text-secondarytext mt-1">Pilih item untuk lihat model 3D-nya dulu.</p>
                                    </div>
                                    <button type="button" data-close-modal="merch-3d-modal" class="rounded-lg border border-gold/40 px-3 py-1.5 text-sm text-gold hover:bg-gold hover:text-black transition">Tutup</button>
                                </div>
                                <div id="merch-selection-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <button type="button" data-inspect-merch="shirt" class="rounded-xl border border-borderdark bg-elevated p-4 text-left text-gold hover:border-gold">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-8 h-8 text-black">
                                            <path d="m8 4 4 2 4-2 5 3-2 5-3-1v9H8v-9l-3 1-2-5 5-3Z"/>
                                        </svg><span class="block font-semibold mt-2">Baju</span><span class="text-xs text-muted">Baju COMS XXI</span>
                                    </button>
                                    <button type="button" data-inspect-merch="bracelet" class="rounded-xl border border-borderdark bg-elevated p-4 text-left text-gold hover:border-gold">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-8 h-8 text-black">
                                            <circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="5"/>
                                        </svg><span class="block font-semibold mt-2">Gelang</span><span class="text-xs text-muted">Gelang luxury</span>
                                    </button>
                                    <button type="button" data-inspect-merch="cap" class="rounded-xl border border-borderdark bg-elevated p-4 text-left text-gold hover:border-gold">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-8 h-8 text-black">
                                            <path d="M4 13a8 8 0 0 1 16 0v2H4v-2Z"/><path d="M4 15h15a2 2 0 0 1 2 2v1H8a4 4 0 0 1-4-3Z"/>
                                        </svg><span class="block font-semibold mt-2">Topi</span><span class="text-xs text-muted">Topi cinema</span>
                                    </button>
                                    <button type="button" data-inspect-merch="keychain" class="rounded-xl border border-borderdark bg-elevated p-4 text-left text-gold hover:border-gold">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-8 h-8 text-black">
                                            <circle cx="8" cy="8" r="4"/><path d="m11 11 9 9m-4-4 2-2m-5-1 2-2"/>
                                        </svg><span class="block font-semibold mt-2">Ganci</span><span class="text-xs text-muted">Ganci klaper</span>
                                    </button>
                                </div>
                                {{-- Mode inspect: tutup popup untuk kembali memilih merchandise --}}
                                <div id="merch-inspector-panel" class="hidden">
                                    <div id="merch-inspector-canvas" class="w-full rounded-xl overflow-hidden border border-borderdark touch-none cursor-grab"></div>
                                </div>
                            </div>
                        </div>
                        <div id="phone-3d-modal" class="hidden absolute inset-0 z-50 bg-black/75 backdrop-blur-sm p-3 sm:p-6 items-center justify-center">
                            <div class="phone-shell rounded-[2rem] border-4 border-gold/70 bg-[#111114] p-3 shadow-2xl flex flex-col overflow-hidden">
                                <div class="flex justify-center pb-2" aria-hidden="true">
                                    <span class="w-16 h-1.5 rounded-full bg-neutral-700"></span>
                                </div>
                                <div class="flex items-center justify-between gap-2 pb-3 border-b border-borderdark">
                                    <button type="button" id="btn-phone-home" class="hidden rounded-lg border border-borderdark px-2.5 py-1.5 text-xs text-gold hover:bg-elevated">
                                        Aplikasi
                                    </button>
                                    <p id="phone-app-title" class="font-bold text-sm text-gold text-center flex-1">HP</p>
                                    <button type="button" id="btn-phone-close" aria-label="Tutup HP" title="Tutup HP"
                                            class="w-9 h-9 rounded-full border border-gold/50 text-gold flex items-center justify-center hover:bg-gold hover:text-black">
                                        <span aria-hidden="true" class="text-xl leading-none">×</span>
                                    </button>
                                </div>

                                <div id="phone-app-home" class="flex-1 min-h-0 flex flex-col justify-center">
                                    <p class="text-xs text-secondarytext text-center mb-5">Pilih aplikasi. Layar ini tidak menyediakan pencarian atau kolom teks.</p>
                                    <div class="grid grid-cols-2 gap-3">
                                        <button type="button" data-phone-app="youtube" class="rounded-2xl border border-borderdark bg-elevated p-4 text-left hover:border-gold">
                                            <span class="w-11 h-11 rounded-xl bg-red-600 text-white flex items-center justify-center text-lg font-bold">▶</span>
                                            <span class="block font-semibold text-sm mt-3">YouTube</span>
                                            <span class="block text-[11px] text-muted mt-1">Trailer film</span>
                                        </button>
                                        <button type="button" data-phone-app="tiktok" class="rounded-2xl border border-borderdark bg-elevated p-4 text-left hover:border-gold">
                                            <span class="w-11 h-11 rounded-xl bg-black border border-white/20 text-white flex items-center justify-center text-lg font-bold">♪</span>
                                            <span class="block font-semibold text-sm mt-3">TikTok</span>
                                            <span class="block text-[11px] text-muted mt-1">Video embed publik</span>
                                        </button>
                                        <button type="button" data-phone-app="camera" class="rounded-2xl border border-borderdark bg-elevated p-4 text-left hover:border-gold col-span-2">
                                            <span class="w-11 h-11 rounded-xl bg-neutral-800 text-white flex items-center justify-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                                                    <path d="M14 4h-4L8 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-4l-2-3Z"/>
                                                    <circle cx="12" cy="13" r="3"/>
                                                </svg>
                                            </span>
                                            <span class="font-semibold text-sm ml-3">Kamera belakang</span>
                                            <span class="text-[11px] text-muted ml-3">Minta izin kamera saat dibuka</span>
                                        </button>
                                    </div>
                                </div>

                                <div id="phone-app-screen" class="hidden flex-1 min-h-0 flex-col pt-3">
                                    <p id="phone-app-description" class="text-[11px] text-secondarytext mb-2"></p>
                                    <div class="phone-app-frame relative flex-1 min-h-0 rounded-xl overflow-hidden bg-black border border-borderdark">
                                        <iframe id="phone-youtube-frame" class="hidden absolute inset-0 w-full h-full border-0" title="YouTube embed" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                        <iframe id="phone-tiktok-frame" class="hidden absolute inset-0 w-full h-full border-0" title="TikTok embed" allow="autoplay; encrypted-media; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                        <video id="phone-camera-video" class="hidden absolute inset-0 w-full h-full object-cover" autoplay muted playsinline></video>
                                        <img id="phone-camera-photo" class="hidden absolute inset-0 w-full h-full object-contain bg-black" alt="Foto dari kamera belakang">
                                        <p id="phone-app-message" class="absolute inset-0 flex items-center justify-center p-5 text-center text-xs text-secondarytext"></p>
                                        <div id="phone-camera-controls" class="hidden absolute inset-x-0 bottom-3 z-10 justify-center gap-2">
                                            <button type="button" id="btn-phone-camera-capture" class="rounded-full bg-white px-4 py-2 text-xs font-bold text-black shadow-lg">Ambil foto</button>
                                            <button type="button" id="btn-phone-camera-retake" class="hidden rounded-full bg-white px-4 py-2 text-xs font-bold text-black shadow-lg">Foto baru</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="cafe-3d-modal" class="hidden absolute inset-0 z-40 bg-black/85 backdrop-blur-sm p-4 sm:p-8 items-center justify-center">
                            <div class="w-full max-w-md rounded-2xl border border-gold/40 bg-[#111114] p-5 sm:p-7 shadow-2xl">
                                <div class="flex items-start justify-between gap-4 mb-5">
                                    <div>
                                        <p class="text-[10px] uppercase tracking-[0.25em] text-gold">Cafe &amp; Concession</p>
                                        <h3 class="text-xl font-bold mt-1">Pilih pesanan</h3>
                                        <p class="text-xs text-secondarytext mt-1">Minuman akan dipegang dengan tangan kanan.</p>
                                    </div>
                                    <button type="button" data-close-modal="cafe-3d-modal" class="rounded-lg border border-gold/40 px-3 py-1.5 text-sm text-gold hover:bg-gold hover:text-black transition">Tutup</button>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <button type="button" id="btn-buy-popcorn" class="rounded-xl border border-borderdark bg-elevated p-4 text-left text-gold hover:border-gold">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-8 h-8 text-black">
                                            <path d="M6 9h12l-1.5 12h-9L6 9Z"/><circle cx="8" cy="5" r="2"/><circle cx="12" cy="4" r="2"/><circle cx="16" cy="5" r="2"/>
                                        </svg><span class="block font-semibold mt-2">Popcorn</span><span class="text-xs text-muted">Caramel hangat</span>
                                    </button>
                                    <button type="button" id="btn-buy-drink" class="rounded-xl border border-borderdark bg-elevated p-4 text-left text-gold hover:border-gold">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-8 h-8 text-black">
                                            <path d="M5 4h14l-1.5 17h-11L5 4Z"/><path d="M7 8h10M11 4V2h2v2"/>
                                        </svg><span class="block font-semibold mt-2">Minuman</span><span class="text-xs text-muted">Minuman dingin</span>
                                    </button>
                                </div>
                            </div>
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

    @elseif($sale && $expired)
    {{-- ============ TIKET EXPIRED ============ --}}
    <section class="mt-10 max-w-2xl mx-auto text-center">
        <p class="text-sm sm:text-base font-medium text-white" style="color: #FFFFFF;">
            Transaksi yang dicari tidak ada / sudah kadaluarsa.
        </p>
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

@push('scripts')
<script>
    (function () {
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const clockEl = document.getElementById('live-clock');
        const dateEl = document.getElementById('live-clock-date');
        @if($sale && !$expired && $sale->showtime)
        const endsAtMs = {{ $sale->showtime->ends_at->getTimestamp() * 1000 }};
        const validUntilEl = document.getElementById('valid-until');
        const countdownEl = document.getElementById('valid-countdown');
        @endif

        function pad(n) { return String(n).padStart(2, '0'); }

        function tick() {
            const nowMs = Date.now();
            // Jam realtime mengikuti zona waktu browser, diselaraskan ke WIB (UTC+7)
            const wib = new Date(nowMs + (7 * 60 + new Date(nowMs).getTimezoneOffset()) * 60000);
            if (clockEl) clockEl.textContent = pad(wib.getHours()) + ':' + pad(wib.getMinutes()) + ':' + pad(wib.getSeconds());
            if (dateEl) dateEl.textContent = '• ' + days[wib.getDay()] + ', ' + wib.getDate() + ' ' + months[wib.getMonth()] + ' ' + wib.getFullYear();

            @if($sale && !$expired && $sale->showtime)
            const diff = endsAtMs - nowMs;
            if (diff <= 0) {
                // Lewat end_time secara realtime → muat ulang agar server menampilkan status kedaluwarsa
                window.location.reload();
                return;
            }
            if (countdownEl) {
                const h = Math.floor(diff / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                countdownEl.textContent = pad(h) + ':' + pad(m) + ':' + pad(s);
            }
            @endif
        }

        tick();
        setInterval(tick, 1000);
    })();
</script>
@endpush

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
        const btnInteract = document.getElementById('btn-3d-interact');
        let cssFullscreenActive = false;

        // Status aktif tombol bulat hitam-emas (dipakai saat tombol ditekan / objek dipegang)
        const setRoundBtnActive = (btn, active) => {
            btn?.classList.toggle('is-active', Boolean(active));
        };

        const cinemaConfig = @json($cinemaConfigData);

        function applyFullscreenUi(active) {
            if (!stage3d || !canvasHost) return;
            stage3d.classList.toggle('fixed', active);
            stage3d.classList.toggle('inset-0', active);
            stage3d.classList.toggle('z-50', active);
            stage3d.classList.toggle('bg-[#070709]', active);
            stage3d.classList.toggle('overflow-hidden', active);
            // Fullscreen: sembunyikan bar menu (Tur Otomatis / Trailer / FPS) & HUD agar fokus
            // (padding/gap/radius diatur lewat CSS .fs-active agar tampil edge-to-edge)
            stage3d.classList.toggle('fs-active', active);
            stage3d.classList.toggle('menu-hidden', active);
            canvasHost.classList.toggle('h-[360px]', !active);
            canvasHost.classList.toggle('sm:h-[520px]', !active);
            canvasHost.classList.toggle('h-full', active);
            btnExitFs?.classList.toggle('hidden', !active);
            mobileControls?.classList.remove('hidden');
            setTimeout(() => window.comsCinema3D?.resize(), 120);
            setTimeout(() => window.comsCinema3D?.resize(), 360);
        }

        // Tombol buka/tutup menu kontrol di layar (fullscreen)
        document.getElementById('btn-3d-menu')?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (!stage3d) return;
            stage3d.classList.toggle('menu-hidden');
            setTimeout(() => window.comsCinema3D?.resize(), 60);
        });

        // Tombol berhenti menonton (icon stop) — satu-satunya tombol saat trailer diputar
        document.getElementById('btn-3d-stop-trailer')?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            window.comsCinema3D?.stopTrailer();
        });

        async function enterFullscreenLandscape() {
            if (!stage3d) return;
            cssFullscreenActive = true;
            // CSS fullscreen dulu agar UI langsung penuh walau native fullscreen
            // tidak tersedia / tidak pernah resolve (mis. di embedded browser)
            applyFullscreenUi(true);

            // Saat trailer sedang diputar, native fullscreen membuat video CSS3D freeze
            // (compositor native fullscreen menghentikan iframe cross-origin) → lewati
            const watchingTrailer = stage3d.classList.contains('watching');
            if (!watchingTrailer) {
                try {
                    if (stage3d.requestFullscreen) {
                        await stage3d.requestFullscreen();
                    } else if (stage3d.webkitRequestFullscreen) {
                        stage3d.webkitRequestFullscreen();
                    }
                } catch (_) {
                    // Fallback: CSS fullscreen sudah aktif, lanjut orientation lock saja
                }
            }
            if (screen.orientation?.lock) {
                screen.orientation.lock('landscape').catch(() => {});
            }
        }

        async function exitFullscreenLandscape() {
            cssFullscreenActive = false;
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
            if (!isFs && !cssFullscreenActive) {
                applyFullscreenUi(false);
            } else if (isFs) {
                applyFullscreenUi(true);
            }
            if (!isFs && !cssFullscreenActive && screen.orientation?.unlock) {
                try { screen.orientation.unlock(); } catch (_) {}
            }
        };
        document.addEventListener('fullscreenchange', onFsChange);
        document.addEventListener('webkitfullscreenchange', onFsChange);

        window.addEventListener('coms-3d-trailer-start', () => {
            // Tetap berada di fullscreen saat trailer diputar —
            // hanya tombol X (Keluar Fullscreen) yang mengeluarkan pengguna dari fullscreen
            cssFullscreenActive = true;
            applyFullscreenUi(true);
        });

        btnFs?.addEventListener('click', enterFullscreenLandscape);
        btnExitFs?.addEventListener('click', exitFullscreenLandscape);

        function setMode(mode) {
            const is3d = mode === '3d';
            panel2d?.classList.toggle('hidden', is3d);
            panel3d?.classList.toggle('hidden', !is3d);

            // Kembali ke denah 2D → tutup fullscreen bila sedang aktif
            if (!is3d && (stage3d?.classList.contains('fs-active') || document.fullscreenElement)) {
                exitFullscreenLandscape();
            }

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
                        onDoorProximity: ({ near, label }) => {
                            if (!btnInteract) return;
                            btnInteract.setAttribute('title', near && label ? label : 'Interaksi');
                            btnInteract.setAttribute('aria-label', near && label ? label : 'Interaksi');
                            setRoundBtnActive(btnInteract, near);
                        },
                    });
                } else {
                    window.comsCinema3D?.resize();
                }

                // Pilih 3D → langsung fullscreen, sembunyikan menu, dan paksa landscape (terbaik di HP)
                enterFullscreenLandscape();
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

        // Button Interaksi (Kasir, Buka/Tutup Pintu & Putar/Hentikan Trailer di Layar)
        btnInteract?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            window.comsCinema3D?.interact();
        });
        btnInteract?.addEventListener('touchstart', (e) => {
            e.stopPropagation();
        }, { passive: true });

        // Button & Popup Lihat Tiket (Animasi Buka Peta dari Tangan)
        const btnTicket3d = document.getElementById('btn-3d-ticket');
        const modalTicket3d = document.getElementById('ticket-3d-modal');

        function openTicketMapPopup() {
            if (!modalTicket3d) return;
            if (document.pointerLockElement) {
                document.exitPointerLock?.();
            }
            modalTicket3d.classList.remove('hidden');
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    modalTicket3d.classList.add('is-open');
                });
            });
        }

        function closeTicketMapPopup() {
            if (!modalTicket3d) return;
            modalTicket3d.classList.remove('is-open');
            setTimeout(() => {
                if (!modalTicket3d.classList.contains('is-open')) {
                    modalTicket3d.classList.add('hidden');
                }
            }, 340);
        }

        window.addEventListener('coms-3d-ticket-received', () => {
            btnTicket3d?.classList.remove('hidden');
            // Saat fullscreen, jangan buka popup tiket agar tidak mengganggu fokus
            if (stage3d?.classList.contains('fs-active')) return;
            openTicketMapPopup();
        });
        window.addEventListener('coms-3d-open-ticket', () => {
            if (stage3d?.classList.contains('watching')) return;
            openTicketMapPopup();
        });

        btnTicket3d?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (modalTicket3d?.classList.contains('is-open')) {
                closeTicketMapPopup();
            } else {
                openTicketMapPopup();
            }
        });
        modalTicket3d?.addEventListener('click', (e) => {
            if (!e.target.closest('.coms-print-ticket')) {
                closeTicketMapPopup();
            }
        });

        // Button Makanan / Popcorn (Pegang / Simpan Popcorn dengan Animasi)
        const btnPopcorn3d = document.getElementById('btn-3d-popcorn');
        const syncPopcornBtn = (holding) => {
            if (!btnPopcorn3d) return;
            setRoundBtnActive(btnPopcorn3d, holding);
        };

        window.addEventListener('coms-3d-popcorn-received', (e) => {
            btnPopcorn3d?.classList.remove('hidden');
            syncPopcornBtn(Boolean(e.detail?.holding ?? true));
        });
        window.addEventListener('coms-3d-popcorn-toggled', (e) => {
            syncPopcornBtn(Boolean(e.detail?.holding));
        });

        btnPopcorn3d?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const holding = window.comsCinema3D?.togglePopcorn();
            syncPopcornBtn(Boolean(holding));
        });

        const btnDrink3d = document.getElementById('btn-3d-drink');
        const btnCharge3d = document.getElementById('btn-3d-charge');
        const btnPhone3d = document.getElementById('btn-3d-phone');
        const merchModal = document.getElementById('merch-3d-modal');
        const cafeModal = document.getElementById('cafe-3d-modal');
        const phoneModal = document.getElementById('phone-3d-modal');
        const phoneHome = document.getElementById('phone-app-home');
        const phoneAppScreen = document.getElementById('phone-app-screen');
        const phoneAppTitle = document.getElementById('phone-app-title');
        const phoneAppDescription = document.getElementById('phone-app-description');
        const phoneAppMessage = document.getElementById('phone-app-message');
        const phoneYoutubeFrame = document.getElementById('phone-youtube-frame');
        const phoneTiktokFrame = document.getElementById('phone-tiktok-frame');
        const phoneCameraVideo = document.getElementById('phone-camera-video');
        const phoneCameraPhoto = document.getElementById('phone-camera-photo');
        const phoneCameraControls = document.getElementById('phone-camera-controls');
        const phoneCameraCaptureButton = document.getElementById('btn-phone-camera-capture');
        const phoneCameraRetakeButton = document.getElementById('btn-phone-camera-retake');
        const phoneHomeButton = document.getElementById('btn-phone-home');
        const merchSelectionGrid = document.getElementById('merch-selection-grid');
        const merchInspectorPanel = document.getElementById('merch-inspector-panel');
        const inspectorHost = document.getElementById('merch-inspector-canvas');
        const merchInspectorTitle = document.getElementById('merch-inspector-title');
        const merchInspectorDescription = document.getElementById('merch-inspector-description');
        const buySelectedMerchButton = document.getElementById('btn-buy-selected-merch');
        const merchNames = {
            shirt: 'Baju COMS XXI',
            bracelet: 'Gelang Luxury',
            cap: 'Topi Cinema',
            keychain: 'Ganci Klaper',
        };
        const merchDescriptions = {
            shirt: 'Putar model bajunya untuk cek detail dari semua sisi.',
            bracelet: 'Geser untuk lihat detail gelang 3D.',
            cap: 'Putar topinya dan cek modelnya dari segala arah.',
            keychain: 'Lihat detail ganci 3D sebelum dibeli.',
        };
        const purchasedMerch = new Set();
        let selectedMerchKey = null;
        let phoneCameraStream = null;
        let selectedPhoneApp = null;

        const showModal = (modal) => {
            modal?.classList.remove('hidden');
            modal?.classList.add('flex');
        };
        const hideModal = (modal) => {
            modal?.classList.remove('flex');
            modal?.classList.add('hidden');
        };
        const syncHandButton = (button, holding) => {
            setRoundBtnActive(button, holding);
        };

        const stopPhoneMedia = () => {
            phoneCameraStream?.getTracks().forEach((track) => track.stop());
            phoneCameraStream = null;
            if (phoneCameraVideo) phoneCameraVideo.srcObject = null;
            [phoneYoutubeFrame, phoneTiktokFrame].forEach((frame) => {
                if (!frame) return;
                frame.removeAttribute('src');
                frame.classList.add('hidden');
            });
            phoneCameraVideo?.classList.add('hidden');
            phoneCameraPhoto?.classList.add('hidden');
            phoneCameraPhoto?.removeAttribute('src');
            phoneCameraControls?.classList.add('hidden');
            phoneCameraCaptureButton?.classList.remove('hidden');
            phoneCameraRetakeButton?.classList.add('hidden');
        };
        const closePhone = () => {
            hideModal(phoneModal);
            stopPhoneMedia();
            selectedPhoneApp = null;
            phoneAppScreen?.classList.add('hidden');
            phoneHome?.classList.remove('hidden');
            phoneHomeButton?.classList.add('hidden');
            if (phoneAppTitle) phoneAppTitle.textContent = 'HP';
            window.comsCinema3D?.setPhoneActive(false);
        };
        const openPhoneHome = () => {
            stopPhoneMedia();
            selectedPhoneApp = null;
            phoneAppScreen?.classList.add('hidden');
            phoneHome?.classList.remove('hidden');
            phoneHomeButton?.classList.add('hidden');
            if (phoneAppTitle) phoneAppTitle.textContent = 'HP';
        };
        const showPhoneAppMessage = (message) => {
            if (!phoneAppMessage) return;
            phoneAppMessage.textContent = message;
            phoneAppMessage.classList.remove('hidden');
        };
        const openPhoneApp = async (app) => {
            if (!phoneAppScreen || !phoneAppTitle || !phoneAppDescription || !phoneAppMessage) return;
            stopPhoneMedia();
            selectedPhoneApp = app;
            phoneHome?.classList.add('hidden');
            phoneAppScreen.classList.remove('hidden');
            phoneHomeButton?.classList.remove('hidden');
            phoneAppMessage.classList.add('hidden');

            if (app === 'youtube') {
                phoneAppTitle.textContent = 'YouTube';
                phoneAppDescription.textContent = 'Trailer film • kontrol langsung dari pemutar embed.';
                const embedUrl = window.comsCinema3D?.getPhoneYoutubeEmbedUrl();
                if (!embedUrl) {
                    showPhoneAppMessage('Trailer YouTube film ini belum tersedia.');
                    return;
                }
                phoneYoutubeFrame.src = embedUrl;
                phoneYoutubeFrame.classList.remove('hidden');
                return;
            }

            if (app === 'tiktok') {
                phoneAppTitle.textContent = 'TikTok';
                phoneAppDescription.textContent = 'Video publik dari pemutar embed TikTok.';
                phoneTiktokFrame.src = 'https://www.tiktok.com/player/v1/6718335390845095173?controls=1&description=1&music_info=1&rel=1';
                phoneTiktokFrame.classList.remove('hidden');
                return;
            }

            if (app === 'camera') {
                phoneAppTitle.textContent = 'Kamera belakang';
                phoneAppDescription.textContent = 'Kamera belakang saja. Izin kamera diminta oleh browser.';
                showPhoneAppMessage('Meminta izin kamera belakang...');
                try {
                    if (!navigator.mediaDevices?.getUserMedia) {
                        throw new Error('Kamera membutuhkan browser yang mendukung media dan koneksi HTTPS.');
                    }
                    const stream = await navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: { facingMode: { exact: 'environment' } },
                    });
                    if (selectedPhoneApp !== 'camera' || phoneModal?.classList.contains('hidden')) {
                        stream.getTracks().forEach((track) => track.stop());
                        return;
                    }
                    phoneCameraStream = stream;
                    phoneCameraVideo.srcObject = stream;
                    phoneCameraVideo.classList.remove('hidden');
                    phoneCameraControls?.classList.remove('hidden');
                    phoneCameraControls?.classList.add('flex');
                    phoneAppMessage.classList.add('hidden');
                    await phoneCameraVideo.play();
                } catch (error) {
                    const message = error.name === 'NotAllowedError'
                        ? 'Izin kamera ditolak. Izinkan kamera di browser lalu coba lagi.'
                        : error.name === 'NotFoundError' || error.name === 'OverconstrainedError'
                            ? 'Kamera belakang tidak tersedia di perangkat ini.'
                            : error.message || 'Kamera tidak dapat dibuka.';
                    showPhoneAppMessage(message);
                }
            }
        };
        const openPhone = () => {
            if (!phoneModal || btnPhone3d?.classList.contains('hidden')) return;
            openPhoneHome();
            showModal(phoneModal);
            window.comsCinema3D?.setPhoneActive(true);
        };

        const updateSelectedMerchPurchaseButton = () => {
            if (!buySelectedMerchButton || !selectedMerchKey) return;
            const isPurchased = purchasedMerch.has(selectedMerchKey);
            buySelectedMerchButton.disabled = isPurchased;
            buySelectedMerchButton.textContent = isPurchased ? 'Sudah dibeli' : 'Beli merchandise';
        };
        const resetMerchInspector = () => {
            selectedMerchKey = null;
            merchInspectorPanel?.classList.add('hidden');
            merchSelectionGrid?.classList.remove('hidden');
            window.comsCinema3D?.closeInspector();
        };
        const inspectSelectedMerch = (key) => {
            if (!merchNames[key] || !inspectorHost) return;
            selectedMerchKey = key;
            merchSelectionGrid?.classList.add('hidden');
            merchInspectorPanel?.classList.remove('hidden');
            if (merchInspectorTitle) merchInspectorTitle.textContent = merchNames[key];
            if (merchInspectorDescription) merchInspectorDescription.textContent = merchDescriptions[key];
            updateSelectedMerchPurchaseButton();
            window.comsCinema3D?.inspectMerch(key, inspectorHost);
        };

        window.addEventListener('coms-3d-open-merch', () => {
            resetMerchInspector();
            showModal(merchModal);
        });
        window.addEventListener('coms-3d-open-cafe', () => showModal(cafeModal));
        window.addEventListener('coms-3d-drink-received', (e) => {
            btnDrink3d?.classList.remove('hidden');
            syncHandButton(btnDrink3d, Boolean(e.detail?.holding ?? true));
        });
        window.addEventListener('coms-3d-drink-toggled', (e) => {
            syncHandButton(btnDrink3d, Boolean(e.detail?.holding));
        });
        window.addEventListener('coms-3d-charge-state', (e) => {
            const { canCharge, charging } = e.detail || {};
            btnCharge3d?.classList.toggle('hidden', !canCharge);
            setRoundBtnActive(btnCharge3d, Boolean(charging));
            btnCharge3d?.setAttribute('aria-label', charging ? 'Cabut Kabel Cas' : 'Colok Kabel Cas');
        });
        window.addEventListener('coms-3d-seat-state', (e) => {
            const seated = Boolean(e.detail?.seated);
            btnPhone3d?.classList.toggle('hidden', !seated);
            if (!seated) closePhone();
        });

        btnDrink3d?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            syncHandButton(btnDrink3d, Boolean(window.comsCinema3D?.toggleDrink()));
        });
        btnCharge3d?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            window.comsCinema3D?.toggleChargingPhone();
        });
        btnPhone3d?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            openPhone();
        });
        document.getElementById('btn-phone-close')?.addEventListener('click', closePhone);
        document.getElementById('btn-phone-home')?.addEventListener('click', openPhoneHome);
        phoneCameraCaptureButton?.addEventListener('click', () => {
            if (!phoneCameraVideo?.videoWidth || !phoneCameraVideo.videoHeight || !phoneCameraPhoto) {
                showPhoneAppMessage('Kamera belum siap. Coba lagi sebentar.');
                return;
            }
            const photoCanvas = document.createElement('canvas');
            photoCanvas.width = phoneCameraVideo.videoWidth;
            photoCanvas.height = phoneCameraVideo.videoHeight;
            const photoContext = photoCanvas.getContext('2d');
            if (!photoContext) {
                showPhoneAppMessage('Foto tidak bisa diambil. Coba buka kamera lagi.');
                return;
            }
            photoContext.drawImage(phoneCameraVideo, 0, 0, photoCanvas.width, photoCanvas.height);
            phoneCameraPhoto.src = photoCanvas.toDataURL('image/jpeg', 0.9);
            phoneCameraPhoto.classList.remove('hidden');
            phoneCameraVideo.classList.add('hidden');
            phoneCameraControls?.classList.remove('hidden');
            phoneCameraCaptureButton?.classList.add('hidden');
            phoneCameraRetakeButton?.classList.remove('hidden');
            phoneCameraStream?.getTracks().forEach((track) => track.stop());
            phoneCameraStream = null;
            phoneCameraVideo.srcObject = null;
        });
        phoneCameraRetakeButton?.addEventListener('click', () => openPhoneApp('camera'));
        phoneModal?.addEventListener('click', (e) => {
            if (e.target === phoneModal) closePhone();
        });
        document.querySelectorAll('[data-phone-app]').forEach((button) => {
            button.addEventListener('click', () => openPhoneApp(button.dataset.phoneApp));
        });

        window.addEventListener('coms-3d-merch-purchased', (e) => {
            if (e.detail?.key) {
                purchasedMerch.add(e.detail.key);
                updateSelectedMerchPurchaseButton();
            }
        });

        document.querySelectorAll('[data-inspect-merch]').forEach((button) => {
            button.addEventListener('click', () => {
                inspectSelectedMerch(button.dataset.inspectMerch);
            });
        });
        buySelectedMerchButton?.addEventListener('click', () => {
            if (selectedMerchKey) window.comsCinema3D?.buyMerch(selectedMerchKey);
        });
        document.getElementById('btn-buy-popcorn')?.addEventListener('click', () => {
            window.comsCinema3D?.buyPopcorn();
            hideModal(cafeModal);
        });
        document.getElementById('btn-buy-drink')?.addEventListener('click', () => {
            window.comsCinema3D?.buyDrink();
            hideModal(cafeModal);
        });
        document.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', () => {
                const modal = document.getElementById(button.dataset.closeModal);
                hideModal(modal);
                if (modal === merchModal) resetMerchInspector();
            });
        });

        // Mode Fokus Layar 3D: saat trailer diputar, sembunyikan semua tombol kontrol
        // (CSS .watching menyisakan hanya 1 tombol icon: Berhenti Menonton)
        window.addEventListener('coms-3d-trailer-focus', (e) => {
            const playing = Boolean(e.detail?.playing);
            stage3d?.classList.toggle('watching', playing);
            if (playing) closeTicketMapPopup();
            setTimeout(() => window.comsCinema3D?.resize(), 80);
        });

        btn2d?.addEventListener('click', () => setMode('2d'));
        btn3d?.addEventListener('click', () => setMode('3d'));
    });
</script>
@endpush
@endif
