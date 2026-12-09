@extends('guest.layout')
@section('title', 'E-Ticket — ' . $sale->transaction_code . ' — COMS Luxury Cinema')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-6 sm:py-10">

    <nav class="text-xs text-muted flex items-center gap-2 mb-5 print:hidden">
        <a href="{{ route('guest.home') }}" class="hover:text-gold transition">Beranda</a>
        <span>/</span>
        <a href="{{ route('purchase.my') }}" class="hover:text-gold transition">Tiket Saya</a>
        <span>/</span>
        <span class="text-gold font-semibold">E-Ticket</span>
    </nav>

    @if(session('success'))
    <div class="bg-successx/10 border border-successx/30 text-successx text-sm rounded-xl p-3.5 mb-5 flex items-center gap-2.5 print:hidden">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    {{-- ============ E-TICKET (TAMPILAN LAYAR) ============ --}}
    <div class="lux-card overflow-hidden print:hidden">
        <div class="bg-gradient-to-r from-gold/20 via-gold/10 to-transparent px-5 sm:px-7 py-5 border-b border-gold/30 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-gold-light via-gold to-gold-dark flex items-center justify-center shadow-lg shadow-gold/20">
                    <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                    </svg>
                </span>
                <div>
                    <p class="text-[10px] uppercase tracking-[0.2em] text-gold font-bold">E-Ticket Resmi</p>
                    <p class="text-lg font-bold text-primarytext font-mono">{{ $sale->transaction_code }}</p>
                </div>
            </div>
            <span class="text-[11px] font-bold px-3 py-1.5 rounded-full bg-successx/15 text-successx border border-successx/40 uppercase tracking-wider">
                Lunas • {{ $sale->payment_method }}
            </span>
        </div>

        <div class="p-5 sm:p-7 grid sm:grid-cols-[110px,1fr] gap-5">
            <img src="{{ $sale->showtime->movie->poster_url }}" alt="{{ $sale->showtime->movie->title }}"
                 class="w-44 sm:w-28 aspect-[2/3] mx-auto sm:mx-0 object-cover rounded-lg border border-borderdark">

            <div class="space-y-3">
                <div>
                    <h1 class="text-2xl font-bold text-primarytext leading-tight">{{ $sale->showtime->movie->title }}</h1>
                    <p class="text-xs text-secondarytext mt-1">
                        {{ $sale->showtime->movie->genre }} • {{ $sale->showtime->movie->duration }} menit • {{ $sale->showtime->movie->age_rating }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-lg bg-elevated border border-borderdark p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Studio</p>
                        <p class="font-semibold text-primarytext mt-0.5">{{ $sale->showtime->studio->name }}</p>
                    </div>
                    <div class="rounded-lg bg-elevated border border-borderdark p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Tanggal &amp; Jam</p>
                        <p class="font-semibold text-primarytext mt-0.5">
                            {{ $sale->showtime->showtime_date->translatedFormat('d M Y') }} •
                            <span class="font-mono text-gold">{{ substr($sale->showtime->start_time, 0, 5) }}</span>
                        </p>
                    </div>
                    <div class="rounded-lg bg-elevated border border-borderdark p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Kursi ({{ $sale->total_seats }})</p>
                        <p class="font-semibold text-gold font-mono mt-0.5">{{ implode(', ', $sale->seats_snapshot ?? []) }}</p>
                    </div>
                    <div class="rounded-lg bg-elevated border border-borderdark p-3">
                        <p class="text-[10px] uppercase tracking-wider text-muted">Total Dibayar</p>
                        <p class="font-semibold text-primarytext mt-0.5">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kode tiket --}}
        <div class="border-t border-dashed border-borderdark px-5 sm:px-7 py-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <p class="text-xs uppercase tracking-[0.2em] text-gold font-bold">Kode Tiket</p>
                <p class="text-[11px] text-muted">Tunjukkan kode ini ke petugas saat masuk studio</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-2.5">
                @foreach($sale->details as $detail)
                <div class="flex items-center justify-between gap-3 rounded-lg bg-elevated border border-borderdark px-4 py-3">
                    <div>
                        <p class="font-mono font-bold text-primarytext text-sm">{{ $detail->ticket_code }}</p>
                        <p class="text-[11px] text-muted">Kursi <span class="text-gold font-bold">{{ $detail->seat->seat_code ?? '-' }}</span> • Rp {{ number_format($detail->price, 0, ',', '.') }}</p>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-1 rounded bg-successx/15 text-successx border border-successx/30 uppercase">{{ $detail->status }}</span>
                </div>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-[11px] text-muted">
                <span>Dibayar: {{ $sale->paid_at?->translatedFormat('d M Y H:i') }} WIB • Metode: {{ $sale->payment_method }} (sandbox)</span>
                @if($sale->payment)
                <span class="font-mono">Ref: {{ $sale->payment->payment_code }}</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Aksi --}}
    <div class="flex flex-wrap gap-3 mt-6 print:hidden">
        <button type="button" onclick="window.print()" class="btn-gold !py-3 !px-6">Cetak / Simpan PDF</button>
    </div>

    {{-- ============ FORMAT CETAK TIKET (SEPERTI ADMIN TIKET) ============ --}}
    @php
        $movieTitle = $sale->showtime->movie->title ?? '-';
        $studioName = $sale->showtime->studio->name ?? '-';
        preg_match('/\d+/', $studioName, $studioMatch);
        $studioNumber = $studioMatch[0] ?? strtoupper(substr($studioName, 0, 2));
        $showDate = $sale->showtime->showtime_date;
        $dateShort = $showDate ? $showDate->format('D, d M') : '-';
        $dateFull = $showDate ? $showDate->format('d M Y') : '-';
        $startTime = $sale->showtime->start_time ? substr($sale->showtime->start_time, 0, 5) : '-';
        $unitPrice = $sale->total_seats > 0 ? ($sale->total_amount / $sale->total_seats) : 0;

        $printItems = $sale->details->count()
            ? $sale->details->map(fn ($d) => [
                'row' => $d->seat->row ?? preg_replace('/\d+/', '', $d->seat->seat_code ?? ''),
                'num' => $d->seat->seat_number ?? preg_replace('/\D+/', '', $d->seat->seat_code ?? ''),
                'price' => $d->price,
                'ticket_code' => $d->ticket_code,
            ])
            : collect($sale->seats_snapshot ?? [])->map(fn ($code, $idx) => [
                'row' => preg_replace('/\d+/', '', $code),
                'num' => preg_replace('/\D+/', '', $code),
                'price' => $unitPrice,
                'ticket_code' => $sale->transaction_code . '-' . ($idx + 1),
            ]);
    @endphp

    <div class="hidden print:block coms-admin-print-wrap">
        @foreach($printItems as $item)
        <div class="coms-admin-ticket">
            {{-- Bagian Kiri (Sobekan Petugas) --}}
            <div class="stub">
                <div>
                    <div class="stub-brand">COMS XXI</div>
                    <div class="stub-title">{{ $movieTitle }}</div>
                    <div>Date: <span class="bold">{{ $dateFull }}</span></div>
                    <div>Time: <span class="bold">{{ $startTime }}</span></div>
                    <div style="margin-top:3px;">Row: <span class="bold">{{ $item['row'] }}</span> &nbsp; Seat: <span class="bold">{{ $item['num'] }}</span></div>
                    <div>Studio: <span class="bold">{{ $studioName }}</span></div>
                    <div>Price: <span class="bold">Rp {{ number_format($item['price'], 0, ',', '.') }}</span></div>
                    <div style="font-size:9px;margin-top:2px;">INCL. TAX</div>
                </div>
                <div class="code-line">
                    <span>{{ $item['ticket_code'] }}</span>
                </div>
            </div>

            {{-- Bagian Kanan (Tiket Penonton) --}}
            <div class="main">
                <div>
                    <div class="main-brand">COMS CINEMA XXI</div>
                    <div class="main-body">
                        <div class="main-info">
                            <div class="main-title">{{ $movieTitle }}</div>
                            <div>DATE: <span class="bold">{{ $dateShort }}</span></div>
                            <div>TIME: <span class="bold">{{ $startTime }}</span></div>
                            <div style="margin-top:4px;font-size:13px;">
                                ROW: <span class="bold">{{ $item['row'] }}</span> &nbsp;&nbsp; SEAT: <span class="bold">{{ $item['num'] }}</span>
                            </div>
                            <div style="margin-top:4px;">Price: <span class="bold">Rp {{ number_format($item['price'], 0, ',', '.') }}</span></div>
                            <div style="font-size:10px;">INCL. TAX</div>
                        </div>
                        <div class="studio-num" title="{{ $studioName }}">{{ $studioNumber }}</div>
                    </div>
                </div>
                <div class="code-line">
                    <span>{{ $item['ticket_code'] }}</span>
                    <span>{{ $sale->transaction_code }} • {{ strtoupper($sale->payment_method) }}</span>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection

@push('styles')
<style>
    @media print {
        html, body {
            background: #FFFFFF !important;
            color: #181818 !important;
            margin: 0 !important;
            padding: 0 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .coms-admin-print-wrap {
            max-width: 560px;
            margin: 0 auto;
            display: flex !important;
            flex-direction: column;
            gap: 14px;
            font-family: 'Courier New', Courier, monospace;
        }
        .coms-admin-ticket {
            position: relative;
            display: grid;
            grid-template-columns: 34% 66%;
            background: #F6F2EA !important;
            color: #181818 !important;
            border: 1px solid #999;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .coms-admin-ticket::before {
            content: "COMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI";
            white-space: pre;
            position: absolute;
            inset: -40px;
            font-family: Georgia, serif;
            font-style: italic;
            font-size: 15px;
            line-height: 2.2;
            letter-spacing: 2px;
            color: rgba(120, 108, 86, 0.11);
            transform: rotate(-16deg);
            pointer-events: none;
            z-index: 0;
        }
        .coms-admin-ticket .stub,
        .coms-admin-ticket .main {
            position: relative;
            z-index: 1;
        }
        .coms-admin-ticket .stub {
            padding: 14px 14px 12px;
            border-right: 1.5px dashed #8B8375;
            font-size: 10.5px;
            line-height: 1.45;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .coms-admin-ticket .stub-brand {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-align: center;
            border-bottom: 1px solid #BFB6A6;
            padding-bottom: 5px;
            margin-bottom: 7px;
        }
        .coms-admin-ticket .stub-title {
            font-family: Arial, Helvetica, sans-serif;
            font-weight: 800;
            font-size: 11px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .coms-admin-ticket .main {
            padding: 14px 18px 12px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .coms-admin-ticket .main-brand {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-align: center;
            border-bottom: 1px solid #BFB6A6;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .coms-admin-ticket .main-body {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 10px;
        }
        .coms-admin-ticket .main-info {
            font-size: 12px;
            line-height: 1.55;
            flex: 1;
        }
        .coms-admin-ticket .main-title {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 6px;
        }
        .coms-admin-ticket .studio-num {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 56px;
            font-weight: 900;
            line-height: 0.9;
            color: #141414;
            padding-left: 6px;
        }
        .coms-admin-ticket .code-line {
            margin-top: 8px;
            padding-top: 5px;
            border-top: 1px dotted #BEB5A5;
            font-size: 9.5px;
            color: #444;
            display: flex;
            justify-content: space-between;
            gap: 6px;
        }
        .coms-admin-ticket .bold { font-weight: 700; }
    }
</style>
@endpush
