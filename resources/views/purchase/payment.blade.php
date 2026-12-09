@extends('guest.layout')
@section('title', 'Pembayaran — ' . $sale->transaction_code . ' — COMS Luxury Cinema')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10">

    <nav class="text-xs text-muted flex items-center gap-2 mb-5">
        <a href="{{ route('guest.home') }}" class="hover:text-gold transition">Beranda</a>
        <span>/</span>
        <a href="{{ route('purchase.my') }}" class="hover:text-gold transition">Tiket Saya</a>
        <span>/</span>
        <span class="text-gold font-semibold">Pembayaran</span>
    </nav>

    {{-- Header transaksi --}}
    <div class="lux-card p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-[10px] uppercase tracking-[0.2em] text-gold font-bold">Pembayaran Sandbox — Otomatis Diterima</p>
            <h1 class="text-xl sm:text-2xl font-bold text-primarytext mt-1">Selesaikan Pembayaran Tiket</h1>
            <p class="text-xs text-secondarytext mt-1">
                No. Transaksi:
                <span class="font-mono text-gold font-bold">{{ $sale->transaction_code }}</span> •
                Kode Pembayaran: <span class="font-mono text-secondarytext">{{ $payment->payment_code }}</span>
            </p>
        </div>
        <div class="text-right">
            <p class="text-[10px] uppercase tracking-wider text-muted">Sisa Waktu Bayar</p>
            <p id="expiry-countdown" class="text-2xl font-bold font-mono text-warningx">--:--</p>
        </div>
    </div>

    @if(session('error'))
    <div class="bg-dangerx/10 border border-dangerx/30 text-dangerx text-sm rounded-xl p-3.5 mb-5">{{ session('error') }}</div>
    @endif
    @if(session('success'))
    <div class="bg-successx/10 border border-successx/30 text-successx text-sm rounded-xl p-3.5 mb-5">{{ session('success') }}</div>
    @endif

    <div class="grid lg:grid-cols-[1fr,340px] gap-6 items-start">
        <div class="space-y-6">
            {{-- ============ PILIH METODE ============ --}}
            <div class="lux-card p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="font-bold text-lg">1. Pilih Metode Pembayaran</h2>
                        <p class="text-xs text-muted">Semua metode hanya simulasi sandbox — tidak ada uang nyata.</p>
                    </div>
                </div>

                @php
                    $paymentGroups = [
                        'qris' => [
                            'title' => 'QRIS',
                            'subtitle' => 'Scan QR dari aplikasi bank atau e-wallet mana saja',
                            'items' => ['qris' => $methods['qris'] ?? 'QRIS'],
                        ],
                        'ewallet' => [
                            'title' => 'E-Wallet',
                            'subtitle' => 'GoPay, DANA',
                            'items' => collect($methods)->only(['gopay', 'dana'])->all(),
                        ],
                        'va' => [
                            'title' => 'Virtual Account',
                            'subtitle' => 'BCA, Mandiri, BRI, BNI',
                            'items' => collect($methods)->filter(fn ($_, $k) => str_starts_with($k, 'va_'))->all(),
                        ],
                    ];
                @endphp

                <form method="POST" action="{{ route('purchase.method', $payment) }}" class="space-y-2.5">
                    @csrf
                    @foreach($paymentGroups as $gKey => $group)
                        @php
                            $isGroupSelected = array_key_exists((string) $selectedMethod, $group['items']);
                        @endphp
                        <div class="rounded-xl border {{ $isGroupSelected ? 'border-gold/60 bg-gold/5' : 'border-borderdark bg-elevated/60' }} overflow-hidden">
                            <button type="button"
                                    class="pay-dropdown-btn w-full px-4 py-3.5 flex items-center justify-between gap-3 text-left hover:bg-elevated transition"
                                    data-target="pay-group-{{ $gKey }}"
                                    aria-expanded="{{ $isGroupSelected ? 'true' : 'false' }}">
                                <div>
                                    <p class="font-bold text-sm text-primarytext">{{ $group['title'] }}</p>
                                    <p class="text-[11px] text-muted mt-0.5">{{ $group['subtitle'] }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if($isGroupSelected)
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-gold text-black">{{ $methods[$selectedMethod] }}</span>
                                    @endif
                                    <svg class="pay-chevron w-4 h-4 text-gold transition-transform duration-200 {{ $isGroupSelected ? 'rotate-180' : '' }}"
                                         fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </button>

                            <div id="pay-group-{{ $gKey }}"
                                 class="pay-dropdown-panel border-t border-borderdark/70 p-3 grid sm:grid-cols-2 gap-2 {{ $isGroupSelected ? '' : 'hidden' }}">
                                @foreach($group['items'] as $key => $label)
                                <button type="submit" name="method" value="{{ $key }}"
                                        class="p-3 rounded-lg border text-left transition flex items-center justify-between gap-2 {{ $selectedMethod === $key ? 'border-gold bg-gold/15 text-primarytext' : 'border-borderdark bg-card text-secondarytext hover:border-gold/60 hover:text-primarytext' }}">
                                    <span class="font-semibold text-sm">{{ $label }}</span>
                                    @if($selectedMethod === $key)
                                    <span class="text-xs font-bold text-gold">✓</span>
                                    @endif
                                </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </form>

                <script>
                    document.querySelectorAll('.pay-dropdown-btn').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const targetId = btn.dataset.target;
                            const panel = document.getElementById(targetId);
                            const chevron = btn.querySelector('.pay-chevron');
                            if (!panel) return;
                            const willOpen = panel.classList.contains('hidden');
                            document.querySelectorAll('.pay-dropdown-panel').forEach((p) => p.classList.add('hidden'));
                            document.querySelectorAll('.pay-chevron').forEach((c) => c.classList.remove('rotate-180'));
                            document.querySelectorAll('.pay-dropdown-btn').forEach((b) => b.setAttribute('aria-expanded', 'false'));
                            if (willOpen) {
                                panel.classList.remove('hidden');
                                chevron?.classList.add('rotate-180');
                                btn.setAttribute('aria-expanded', 'true');
                            }
                        });
                    });
                </script>
            </div>

            {{-- ============ INSTRUKSI PEMBAYARAN ============ --}}
            @if($selectedMethod)
            <div class="lux-card p-5 sm:p-6" id="payment-instructions">
                <h2 class="font-bold text-lg mb-1">2. Instruksi Pembayaran</h2>
                <p class="text-xs text-muted mb-5">
                    Metode: <span class="text-gold font-semibold">{{ $methods[$selectedMethod] }}</span> —
                    sandbox akan <b class="text-successx">menerima pembayaran otomatis</b> beberapa detik setelah Anda menekan tombol bayar.
                </p>

                <div class="grid sm:grid-cols-2 gap-5 items-start">
                    {{-- Instruksi per metode --}}
                    <div class="space-y-4">
                        @if($selectedMethod === 'qris')
                        <div class="rounded-xl border border-borderdark bg-white p-4 flex flex-col items-center text-center">
                            <div id="qris-box" class="w-44 h-44 flex items-center justify-center">
                                <span class="text-xs text-gray-500">Memuat QR...</span>
                            </div>
                            <p class="text-xs font-bold text-gray-800 mt-3">QRIS SANDBOX</p>
                            <p class="text-[11px] text-gray-500">Merchant: COMS Luxury Cinema</p>
                        </div>
                        <ul class="text-xs text-secondarytext space-y-1.5 list-disc list-inside">
                            <li>Buka aplikasi bank / e-wallet pilihan Anda.</li>
                            <li>Pilih menu <b>Scan / QRIS</b> lalu pindai kode di samping.</li>
                            <li>Pastikan nominal <b>Rp {{ number_format($payment->amount, 0, ',', '.') }}</b> sesuai.</li>
                            <li>Selesaikan pembayaran, lalu tekan tombol bayar di bawah.</li>
                        </ul>

                        @elseif(in_array($selectedMethod, ['gopay', 'dana']))
                        <div class="rounded-xl border border-borderdark bg-elevated p-4">
                            <p class="text-[11px] uppercase tracking-wider text-muted">Kirim ke {{ strtoupper($selectedMethod) }}</p>
                            <p class="text-lg font-mono font-bold text-gold mt-1 select-all">{{ $payment->account_number }}</p>
                            <p class="text-[11px] text-secondarytext mt-1">A/N: COMS Luxury Cinema (Sandbox)</p>
                        </div>
                        <button type="button" data-copy="{{ $payment->account_number }}"
                                class="btn-dark !py-2 !px-4 text-xs w-full copy-btn">Salin Nomor Tujuan</button>
                        <ul class="text-xs text-secondarytext space-y-1.5 list-disc list-inside">
                            <li>Buka aplikasi <b>{{ $methods[$selectedMethod] }}</b> Anda.</li>
                            <li>Pilih menu <b>Kirim / Transfer</b>.</li>
                            <li>Masukkan nomor tujuan di atas.</li>
                            <li>Isi nominal <b>Rp {{ number_format($payment->amount, 0, ',', '.') }}</b> lalu konfirmasi.</li>
                        </ul>

                        @else
                        <div class="rounded-xl border border-borderdark bg-elevated p-4">
                            <p class="text-[11px] uppercase tracking-wider text-muted">Bank {{ strtoupper(substr($selectedMethod, 3)) }}</p>
                            <p class="text-lg font-mono font-bold text-gold mt-1 select-all">{{ $payment->account_number }}</p>
                            <p class="text-[11px] text-secondarytext mt-1">A/N: {{ $sale->customer_name ?? 'Pelanggan COMS' }}</p>
                        </div>
                        <button type="button" data-copy="{{ $payment->account_number }}"
                                class="btn-dark !py-2 !px-4 text-xs w-full copy-btn">Salin Nomor Virtual Account</button>
                        <ul class="text-xs text-secondarytext space-y-1.5 list-disc list-inside">
                            <li>Masuk ke <b>ATM / Mobile Banking / Internet Banking</b> {{ strtoupper(substr($selectedMethod, 3)) }}.</li>
                            <li>Pilih menu <b>Transfer</b> → <b>Virtual Account</b>.</li>
                            <li>Masukkan nomor VA di atas.</li>
                            <li>Transfer <b>Rp {{ number_format($payment->amount, 0, ',', '.') }}</b> lalu simpan bukti.</li>
                        </ul>
                        @endif
                    </div>

                    {{-- Bayar --}}
                    <div class="rounded-xl border border-gold/30 bg-gold/5 p-5 space-y-4">
                        <div class="text-center">
                            <p class="text-[11px] uppercase tracking-wider text-muted">Total Pembayaran</p>
                            <p class="text-3xl font-bold text-gold mt-1">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                            <p class="text-[11px] text-secondarytext mt-1 font-mono">{{ $payment->payment_code }}</p>
                        </div>

                        <div class="rounded-lg bg-elevated border border-borderdark p-3 text-center">
                            <p class="text-[11px] text-secondarytext">
                                Status: <span class="font-bold text-warningx">MENUNGGU PEMBAYARAN</span>
                            </p>
                            <p id="auto-hint" class="text-[11px] text-muted mt-1">Pembayaran sandbox diterima otomatis dalam <span id="auto-countdown" class="text-gold font-bold">5</span> detik...</p>
                        </div>

                        <form id="pay-form" method="POST" action="{{ route('purchase.sandbox', $payment) }}">
                            @csrf
                            <button type="submit" class="btn-gold w-full !py-3.5 text-sm">
                                Bayar Sekarang (Simulasi Sandbox)
                            </button>
                        </form>

                        <p class="text-[11px] text-muted text-center leading-relaxed">
                            Ini adalah <b>mode sandbox</b>: pembayaran diterima otomatis tanpa transfer uang nyata, seperti halnya beli tiket di loket.
                        </p>
                    </div>
                </div>
            </div>
            @else
            <div class="lux-card p-6 text-center border-dashed">
                <p class="text-secondarytext text-sm font-semibold">Pilih salah satu metode pembayaran di atas untuk melanjutkan.</p>
                <p class="text-xs text-muted mt-1">Tersedia: QRIS, GoPay, DANA, serta Virtual Account BCA, Mandiri, BRI, dan BNI.</p>
            </div>
            @endif
        </div>

        {{-- ============ RINGKASAN ============ --}}
        <div class="lux-card p-6 sticky top-24">
            <h3 class="font-bold text-lg">Ringkasan Pesanan</h3>
            <div class="mt-4 space-y-2 text-sm">
                <p class="flex justify-between gap-3"><span class="text-muted">Film</span> <b class="text-right">{{ $sale->showtime->movie->title }}</b></p>
                <p class="flex justify-between gap-3"><span class="text-muted">Studio</span> <span class="text-right">{{ $sale->showtime->studio->name }}</span></p>
                <p class="flex justify-between gap-3"><span class="text-muted">Jadwal</span> <span class="text-right">{{ $sale->showtime->showtime_date->format('d M Y') }} • {{ substr($sale->showtime->start_time, 0, 5) }}</span></p>
                <p class="flex justify-between gap-3"><span class="text-muted">Kursi</span> <span class="text-right font-mono text-gold font-semibold">{{ implode(', ', $sale->seats_snapshot ?? []) }}</span></p>
                <p class="flex justify-between gap-3"><span class="text-muted">Jumlah kursi</span> <span class="text-right">{{ $sale->total_seats }}</span></p>
            </div>
            <hr class="border-borderdark my-4">
            <div class="flex justify-between items-center">
                <span class="text-muted text-sm">Total</span>
                <span class="text-2xl font-bold text-gold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
            </div>
            <a href="{{ route('purchase.my') }}" class="block text-center text-xs text-gold hover:underline mt-4">Lihat Tiket Saya →</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    {{-- Muat skrip eksternal dengan batas waktu: UI tidak pernah macet jika CDN lambat/tidak terjangkau --}}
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

    @if(session('success'))
    showToast('success', @js(session('success')));
    @endif
    @if(session('error'))
    showToast('error', @js(session('error')));
    @endif
    @if($errors->any())
    showToast('error', @js($errors->first()));
    @endif

    // --- QRIS: generate QR sandbox (muat pustaka QR tanpa memblokir halaman) ---
    (function () {
        const box = document.getElementById('qris-box');
        if (!box) return;

        const payload = 'QRIS-SANDBOX|COMS CINEMA|{{ $payment->payment_code }}|{{ $payment->amount }}';
        const fallback = () => {
            box.innerHTML = '<div class="w-40 h-40 border-2 border-gray-300 rounded flex flex-col items-center justify-center text-gray-700 text-center text-xs font-bold p-2">QRIS<br>SANDBOX<br><span class="font-mono text-[9px] font-normal break-all px-1">{{ $payment->payment_code }}</span></div>';
        };
        const generate = () => {
            if (typeof QRCode === 'undefined') {
                fallback();
                return;
            }
            box.innerHTML = '';
            new QRCode(box, {
                text: payload,
                width: 176,
                height: 176,
                colorDark: '#111111',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        };

        if (typeof QRCode !== 'undefined') {
            generate();
            return;
        }

        loadExternalScript('https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js', 2500).then(generate);
    })();

    // --- Copy nomor tujuan ---
    document.querySelectorAll('.copy-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                showToast('success', 'Nomor disalin.');
            } catch (e) {
                showToast('info', btn.dataset.copy);
            }
        });
    });

    // --- Hitung mundur kedaluwarsa (15 menit) ---
    (function () {
        const el = document.getElementById('expiry-countdown');
        const expiresAt = new Date('{{ $payment->expires_at?->toIso8601String() }}').getTime();
        if (!el || isNaN(expiresAt)) return;

        function tick() {
            const diff = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
            const m = String(Math.floor(diff / 60)).padStart(2, '0');
            const s = String(diff % 60).padStart(2, '0');
            el.textContent = m + ':' + s;
            if (diff <= 0) {
                window.location.reload();
            }
        }
        tick();
        setInterval(tick, 1000);
    })();

    // --- Sandbox: pembayaran diterima otomatis dalam 5 detik ---
    (function () {
        const form = document.getElementById('pay-form');
        const counter = document.getElementById('auto-countdown');
        if (!form || !counter) return;

        let left = 5;
        const timer = setInterval(() => {
            left -= 1;
            counter.textContent = Math.max(0, left);
            if (left <= 0) {
                clearInterval(timer);
                form.submit();
            }
        }, 1000);
    })();
</script>
@endpush
