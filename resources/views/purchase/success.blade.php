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

    {{-- ============ E-TICKET ============ --}}
    <div class="lux-card overflow-hidden">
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
                 class="w-full sm:w-28 h-40 sm:h-40 object-cover rounded-lg border border-borderdark">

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
        <button onclick="window.print()" class="btn-gold !py-3 !px-6">Cetak / Simpan PDF</button>
        <a href="{{ route('purchase.my') }}" class="btn-dark !py-3 !px-6">Tiket Saya</a>
        <a href="{{ route('guest.index', ['code' => $sale->transaction_code]) }}" class="btn-dark !py-3 !px-6">Cek Peta Kursi</a>
        <a href="{{ route('guest.home') }}" class="btn-dark !py-3 !px-6">Beranda</a>
    </div>
</div>
@endsection
