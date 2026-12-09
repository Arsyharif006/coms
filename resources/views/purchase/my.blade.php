@extends('guest.layout')
@section('title', 'Tiket Saya — COMS Luxury Cinema')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-10">

    <nav class="text-xs text-muted flex items-center gap-2 mb-5">
        <a href="{{ route('guest.home') }}" class="hover:text-gold transition">Beranda</a>
        <span>/</span>
        <span class="text-gold font-semibold">Tiket Saya</span>
    </nav>

    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-1.5 h-6 rounded-full bg-gold"></span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Tiket Saya</h1>
            </div>
            <p class="text-sm text-muted mt-1 ml-3.5">Halo, <span class="text-gold font-semibold">{{ auth('customer')->user()->username }}</span> — berikut riwayat pembelian tiket Anda.</p>
        </div>
        <a href="{{ route('guest.home') }}" class="btn-gold !py-2.5 !px-5 text-sm">+ Beli Tiket Lagi</a>
    </div>

    @if(session('error'))
    <div class="bg-dangerx/10 border border-dangerx/30 text-dangerx text-sm rounded-xl p-3.5 mb-5">{{ session('error') }}</div>
    @endif
    @if(session('success'))
    <div class="bg-successx/10 border border-successx/30 text-successx text-sm rounded-xl p-3.5 mb-5">{{ session('success') }}</div>
    @endif

    @if($sales->isEmpty())
    <div class="lux-card p-12 text-center">
        <p class="text-secondarytext font-semibold">Anda belum memiliki tiket.</p>
        <p class="text-xs text-muted mt-2">Pilih film favorit Anda lalu tekan "Beli Tiket" untuk mulai memesan kursi.</p>
        <a href="{{ route('guest.home') }}" class="btn-gold mt-5 !py-3 !px-6">Lihat Film Sedang Tayang</a>
    </div>
    @else
    <div class="space-y-4">
        @foreach($sales as $sale)
        @php
            $statusStyle = match ($sale->status) {
                'paid' => 'bg-successx/15 text-successx border-successx/40',
                'pending' => 'bg-warningx/15 text-warningx border-warningx/40',
                default => 'bg-dangerx/15 text-dangerx border-dangerx/40',
            };
            $statusLabel = match ($sale->status) {
                'paid' => 'Lunas',
                'pending' => 'Menunggu Pembayaran',
                default => 'Dibatalkan',
            };
        @endphp
        <div class="lux-card p-5 flex flex-wrap items-center gap-4 justify-between">
            <div class="flex items-center gap-4 min-w-[240px]">
                <img src="{{ $sale->showtime->movie->poster_url }}" alt="" class="w-14 h-20 object-cover rounded-lg border border-borderdark shrink-0">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="font-bold text-primarytext">{{ $sale->showtime->movie->title }}</p>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border uppercase tracking-wider {{ $statusStyle }}">{{ $statusLabel }}</span>
                    </div>
                    <p class="text-xs text-secondarytext mt-1">
                        {{ $sale->showtime->studio->name }} •
                        {{ $sale->showtime->showtime_date->format('d M Y') }} •
                        <span class="font-mono text-gold">{{ substr($sale->showtime->start_time, 0, 5) }}</span>
                    </p>
                    <p class="text-[11px] text-muted mt-1 font-mono">{{ $sale->transaction_code }}</p>
                </div>
            </div>

            <div class="text-right space-y-1">
                <p class="text-xs text-muted">Kursi: <span class="text-gold font-mono font-bold">{{ implode(', ', $sale->seats_snapshot ?? []) }}</span></p>
                <p class="font-bold text-primarytext">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</p>
                <p class="text-[11px] text-muted">{{ $sale->payment_method }} @if($sale->payment && $sale->payment->isPending()) (sandbox) @endif</p>
            </div>

            <div class="flex gap-2 w-full sm:w-auto justify-end">
                @if($sale->status === 'paid')
                    <a href="{{ route('purchase.success', $sale) }}" class="btn-gold !py-2.5 !px-4 text-xs">Lihat E-Ticket</a>
                @elseif($sale->status === 'pending' && $sale->payment)
                    <a href="{{ route('purchase.payment', $sale->payment) }}" class="btn-gold !py-2.5 !px-4 text-xs">Lanjut Bayar</a>
                @endif
                <a href="{{ route('guest.index', ['code' => $sale->transaction_code]) }}" class="btn-dark !py-2.5 !px-4 text-xs">Cek Kursi</a>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
