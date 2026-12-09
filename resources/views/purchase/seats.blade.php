@extends('guest.layout')
@section('title', 'Pilih Kursi — ' . $movie->title . ' — COMS Luxury Cinema')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10">

    {{-- Breadcrumb --}}
    <nav class="text-xs text-muted flex items-center gap-2 mb-5">
        <a href="{{ route('guest.home') }}" class="hover:text-gold transition">Beranda</a>
        <span>/</span>
        <a href="{{ route('guest.movie', $movie) }}" class="hover:text-gold transition">{{ $movie->title }}</a>
        <span>/</span>
        <span class="text-gold font-semibold">Pilih Kursi</span>
    </nav>

    @if(session('error'))
    <div class="bg-dangerx/10 border border-dangerx/30 text-dangerx text-sm rounded-xl p-3.5 mb-5">{{ session('error') }}</div>
    @endif
    @if(session('success'))
    <div class="bg-successx/10 border border-successx/30 text-successx text-sm rounded-xl p-3.5 mb-5">{{ session('success') }}</div>
    @endif

    {{-- Info jadwal --}}
    <div class="lux-card p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="w-14 h-20 object-cover rounded-lg border border-borderdark">
            <div>
                <p class="text-[10px] uppercase tracking-[0.2em] text-gold font-bold">Beli Tiket Online</p>
                <h1 class="text-xl sm:text-2xl font-bold text-primarytext leading-tight">{{ $movie->title }}</h1>
                <p class="text-xs text-secondarytext mt-1">
                    {{ $studio->name }} ({{ $studio->studio_type ?? 'Regular' }}) •
                    {{ $showtime->showtime_date->translatedFormat('l, d M Y') }} •
                    <span class="font-mono text-gold font-semibold">{{ substr($showtime->start_time, 0, 5) }} - {{ substr($showtime->end_time, 0, 5) }}</span>
                </p>
            </div>
        </div>
        <div class="text-right">
            <p class="text-[10px] uppercase tracking-wider text-muted">Harga per Kursi</p>
            <p class="text-xl font-bold text-gold">Rp {{ number_format($showtime->ticket_price, 0, ',', '.') }}</p>
            <p class="text-[11px] text-muted mt-0.5">Maks. {{ $maxSeats }} kursi / transaksi</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-[1fr,340px] gap-6 items-start">
        {{-- ============ PETA KURSI ============ --}}
        <div class="lux-card p-4 sm:p-7 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-bold text-lg">Pilih Kursi Anda</h2>
                    <p class="text-xs text-muted">Klik kursi untuk memilih / membatalkan pilihan</p>
                </div>
                <div class="flex flex-wrap gap-3 text-[11px] text-secondarytext">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-elevated border border-successx/40"></span> Tersedia</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-gold"></span> Dipilih</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-dangerx/20 border border-dangerx/40"></span> Terjual</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-warningx/20 border border-warningx/40"></span> Ditahan</span>
                </div>
            </div>

            {{-- Layar --}}
            <div class="mx-auto w-3/4 h-1.5 bg-gradient-to-r from-transparent via-gold to-transparent rounded-full mb-1"></div>
            <p class="text-center text-[10px] tracking-[0.4em] text-muted mb-6">LAYAR</p>

            <div class="w-full overflow-x-auto pb-2 hide-scrollbar">
                <div class="w-max mx-auto space-y-1.5">
                    @forelse($seatGroups as $row => $seats)
                        @php $halfIdx = (int) ceil($seats->count() / 2); @endphp
                        <div class="flex items-center gap-1">
                            <span class="w-5 shrink-0 text-xs font-bold text-gold">{{ $row }}</span>
                            @foreach($seats->values() as $sIdx => $seat)
                                @if($sIdx === $halfIdx)
                                    <span class="w-4 sm:w-7 shrink-0" aria-hidden="true"></span>
                                @endif
                                @php
                                    $isSold = in_array($seat->id, $soldSeatIds);
                                    $isPending = ! $isSold && in_array($seat->seat_code, $pendingCodes);
                                @endphp
                                <button type="button"
                                        class="seat-btn shrink-0 w-7 h-7 sm:w-8 sm:h-8 rounded text-[10px] sm:text-[11px] font-bold transition"
                                        data-seat-id="{{ $seat->id }}"
                                        data-seat-code="{{ $seat->seat_code }}"
                                        data-state="{{ $isSold ? 'sold' : ($isPending ? 'pending' : 'available') }}"
                                        {{ ($isSold || $isPending) ? 'disabled' : '' }}
                                        title="{{ $seat->seat_code }}{{ $isSold ? ' — terjual' : ($isPending ? ' — sedang diproses' : '') }}">
                                    {{ $seat->seat_number }}
                                </button>
                            @endforeach
                            <span class="w-5 shrink-0 text-right text-xs font-bold text-gold">{{ $row }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-muted py-6">Studio ini belum memiliki kursi.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ============ RINGKASAN & CHECKOUT ============ --}}
        <div class="lux-card p-6 sticky top-24">
            <h3 class="font-bold text-lg">Ringkasan Pesanan</h3>

            <div class="mt-4 space-y-2 text-sm">
                <p class="flex justify-between gap-3"><span class="text-muted">Film</span> <b class="text-right">{{ $movie->title }}</b></p>
                <p class="flex justify-between gap-3"><span class="text-muted">Studio</span> <span class="text-right">{{ $studio->name }}</span></p>
                <p class="flex justify-between gap-3"><span class="text-muted">Jadwal</span> <span class="text-right">{{ $showtime->showtime_date->format('d M Y') }} • {{ substr($showtime->start_time, 0, 5) }}</span></p>
                <p class="flex justify-between gap-3"><span class="text-muted">Harga / kursi</span> <span class="text-right">Rp {{ number_format($showtime->ticket_price, 0, ',', '.') }}</span></p>
            </div>

            <hr class="border-borderdark my-4">

            <p class="text-sm text-muted">Kursi dipilih (<span id="seat-count" class="text-gold font-bold">0</span>/{{ $maxSeats }}):</p>
            <div id="selected-codes" class="flex flex-wrap gap-1.5 mt-2 min-h-[28px]">
                <span class="text-xs text-muted">Belum ada kursi dipilih</span>
            </div>

            <div class="flex justify-between items-center mt-5">
                <span class="text-muted text-sm">Total</span>
                <span id="total-display" class="text-2xl font-bold text-gold">Rp 0</span>
            </div>

            <form id="checkout-form" method="POST" action="{{ route('purchase.checkout', $showtime) }}">
                @csrf
                <div id="seat-inputs"></div>

                <button type="submit" id="checkout-btn" disabled
                        class="btn-gold w-full mt-4 !py-3 disabled:opacity-40 disabled:cursor-not-allowed">
                    Lanjut ke Pembayaran →
                </button>
            </form>

            <p class="text-[11px] text-muted mt-3 leading-relaxed">
                Kursi ditahan <b class="text-secondarytext">10 menit</b> selama proses pembayaran sandbox (QRIS, GoPay, DANA, atau Virtual Account bank).
            </p>
            <a href="{{ route('guest.movie', $movie) }}" class="block text-center text-xs text-gold hover:underline mt-2">← Kembali ke jadwal tayang</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    {{-- Muat skrip eksternal dengan batas waktu agar UI tidak pernah macet jika CDN lambat --}}
    function loadExternalScript(src, timeoutMs) {
        return new Promise((resolve) => {
            const script = document.createElement('script');
            let settled = false;
            const finish = (ok) => { if (settled) return; settled = true; resolve(ok); };
            script.src = src;
            script.async = true;
            script.onload = () => finish(true);
            script.onerror = () => finish(false);
            document.head.appendChild(script);
            setTimeout(() => finish(false), timeoutMs || 2500);
        });
    }

    const toastHost = document.createElement('div');
    toastHost.className = 'fixed top-4 right-4 z-50 space-y-2 pointer-events-none';
    document.body.appendChild(toastHost);

    function showToast(icon, title) {
        if (window.ComsSwalToast) {
            window.ComsSwalToast.fire({ icon: icon, title: title });
            return;
        }
        const item = document.createElement('div');
        const tone = icon === 'success' ? 'border-successx/50 text-successx'
            : (icon === 'error' ? 'border-dangerx/50 text-dangerx' : 'border-gold/50 text-gold');
        item.className = 'pointer-events-auto max-w-xs rounded-xl border ' + tone + ' bg-card px-4 py-3 text-sm shadow-xl';
        item.textContent = title;
        toastHost.appendChild(item);
        setTimeout(() => item.remove(), 3500);
    }

    loadExternalScript('https://cdn.jsdelivr.net/npm/sweetalert2@11', 2500).then((ok) => {
        if (ok && window.Swal) {
            window.ComsSwalToast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true,
                background: '#17171B',
                color: '#F5F3EF'
            });
        }
    });

    const PRICE = {{ (float) $showtime->ticket_price }};
    const MAX_SEATS = {{ $maxSeats }};
    const seatButtons = document.querySelectorAll('.seat-btn');
    const selected = new Map();

    const countEl = document.getElementById('seat-count');
    const codesEl = document.getElementById('selected-codes');
    const totalEl = document.getElementById('total-display');
    const inputsEl = document.getElementById('seat-inputs');
    const btnEl = document.getElementById('checkout-btn');

    function applyStateStyles(btn, state, isSelected) {
        btn.className = 'seat-btn w-7 h-7 sm:w-8 sm:h-8 rounded text-[10px] sm:text-[11px] font-bold transition';
        if (state === 'sold') {
            btn.classList.add('bg-dangerx/20', 'text-dangerx', 'border', 'border-dangerx/40', 'cursor-not-allowed');
        } else if (state === 'pending') {
            btn.classList.add('bg-warningx/20', 'text-warningx', 'border', 'border-warningx/40', 'cursor-not-allowed');
        } else if (isSelected) {
            btn.classList.add('bg-gold', 'text-black', 'shadow-lg', 'shadow-gold/30');
        } else {
            btn.classList.add('bg-elevated', 'border', 'border-successx/40', 'text-successx', 'hover:bg-successx', 'hover:text-black');
        }
    }

    function render() {
        countEl.textContent = selected.size;
        const total = selected.size * PRICE;
        totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');

        codesEl.innerHTML = '';
        if (selected.size === 0) {
            codesEl.innerHTML = '<span class="text-xs text-muted">Belum ada kursi dipilih</span>';
        } else {
            selected.forEach((code) => {
                const span = document.createElement('span');
                span.className = 'text-xs px-2 py-1 rounded bg-gold/15 text-gold border border-gold/40 font-bold';
                span.textContent = code;
                codesEl.appendChild(span);
            });
        }

        inputsEl.innerHTML = '';
        selected.forEach((code, id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'seats[]';
            input.value = id;
            inputsEl.appendChild(input);
        });

        btnEl.disabled = selected.size === 0;
    }

    seatButtons.forEach((btn) => {
        applyStateStyles(btn, btn.dataset.state, false);

        if (btn.dataset.state !== 'available') {
            return;
        }

        btn.addEventListener('click', () => {
            const id = parseInt(btn.getAttribute('data-seat-id'), 10);
            const code = btn.getAttribute('data-seat-code');

            if (selected.has(id)) {
                selected.delete(id);
                applyStateStyles(btn, 'available', false);
            } else {
                if (selected.size >= MAX_SEATS) {
                    showToast('warning', 'Maksimal ' + MAX_SEATS + ' kursi per transaksi.');
                    return;
                }
                selected.set(id, code);
                applyStateStyles(btn, 'available', true);
            }

            render();
        });
    });

    document.getElementById('checkout-form').addEventListener('submit', (e) => {
        if (selected.size === 0) {
            e.preventDefault();
            showToast('warning', 'Pilih minimal 1 kursi terlebih dahulu.');
        }
    });

    @if(session('success'))
    showToast('success', @js(session('success')));
    @endif
    @if(session('error'))
    showToast('error', @js(session('error')));
    @endif
    @if($errors->any())
    showToast('error', @js($errors->first()));
    @endif

    render();
</script>
@endpush
