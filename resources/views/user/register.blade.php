<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan — COMS Luxury Cinema</title>
    @vite(['resources/css/app.css'])
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-base text-primarytext min-h-screen flex items-center justify-center p-4 sm:p-6 selection:bg-gold selection:text-black"
      style="background: radial-gradient(ellipse at top, #1D1C24 0%, #0B0B0D 60%);">

<div class="w-full max-w-5xl grid lg:grid-cols-2 rounded-2xl overflow-hidden border border-borderdark bg-card shadow-2xl shadow-black/80">

    {{-- ============ PANEL KIRI: PROMO ============ --}}
    <div class="hidden lg:flex flex-col justify-between p-10 relative overflow-hidden bg-[#101014] border-r border-borderdark">
        <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-gold/15 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -right-24 w-72 h-72 rounded-full bg-gold/10 blur-3xl pointer-events-none"></div>

        <div class="relative z-10">
            <a href="{{ route('guest.home') }}" class="inline-flex items-center gap-3 group">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-gold-light via-gold to-gold-dark flex items-center justify-center shadow-lg shadow-gold/20 group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6 text-black" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                    </svg>
                </div>
                <div class="leading-none">
                    <div class="flex items-center gap-1.5">
                        <span class="font-bold tracking-wider text-lg text-primarytext">COMS</span>
                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-gold/15 text-gold border border-gold/30 uppercase tracking-wider">XXI</span>
                    </div>
                    <p class="text-[9px] text-gold tracking-[0.28em] uppercase mt-1">Luxury Cinema</p>
                </div>
            </a>

            <div class="mt-12 space-y-4">
                <span class="text-[11px] font-bold uppercase tracking-[0.25em] text-gold">Pelanggan Portal</span>
                <h1 class="text-3xl font-bold leading-tight text-primarytext">
                    Buat Akun, Langsung Pesan Kursi
                </h1>
                <p class="text-sm text-secondarytext leading-relaxed">
                    Daftar gratis dengan username, email, dan password. Semua riwayat tiket Anda tersimpan dan bisa dicek kapan saja.
                </p>
            </div>

            <div class="mt-10 space-y-3.5 text-xs text-secondarytext">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-elevated border border-borderdark flex items-center justify-center text-gold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <span>Username, Email &amp; Password — selesai dalam 1 menit</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-elevated border border-borderdark flex items-center justify-center text-gold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <span>Akun pelanggan terpisah dari akun petugas bioskop</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-elevated border border-borderdark flex items-center justify-center text-gold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 9v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span>Pembayaran sandbox: QRIS, GoPay, DANA &amp; VA Bank</span>
                </div>
            </div>
        </div>

        <div class="relative z-10 pt-8 border-t border-borderdark/80 flex items-center justify-between text-xs text-muted">
            <span>© {{ date('Y') }} COMS Luxury Cinema</span>
            <span class="text-gold/80">Pelanggan Portal</span>
        </div>
    </div>

    {{-- ============ PANEL KANAN: FORM REGISTER ============ --}}
    <div class="p-6 sm:p-10 lg:p-12 flex flex-col justify-center bg-card">
        <div class="lg:hidden flex items-center justify-between mb-8 pb-5 border-b border-borderdark">
            <a href="{{ route('guest.home') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-gold-light to-gold-dark flex items-center justify-center">
                    <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                    </svg>
                </div>
                <div class="leading-none">
                    <p class="font-bold tracking-wide text-sm">COMS</p>
                    <p class="text-[9px] text-gold tracking-[0.25em] uppercase mt-0.5">Luxury Cinema</p>
                </div>
            </a>
            <a href="{{ route('guest.home') }}" class="text-xs text-gold hover:underline">Beranda</a>
        </div>

        <div class="mb-7">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-gold">Akun Pelanggan</p>
            <h2 class="text-2xl font-bold mt-1.5 text-primarytext">Daftar Akun Baru</h2>
            <p class="text-sm text-muted mt-1">Sudah punya akun?
                <a href="{{ route('user.login') }}" class="text-gold font-semibold hover:underline">Masuk di sini</a>.
            </p>
        </div>

        @if(session('error'))
        <div class="bg-dangerx/10 border border-dangerx/30 text-dangerx text-sm rounded-xl p-3.5 mb-5 flex items-center gap-2.5">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="bg-dangerx/10 border border-dangerx/30 text-dangerx text-sm rounded-xl p-3.5 mb-5 space-y-1">
            @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
            @endforeach
        </div>
        @endif

        <form action="{{ route('user.register.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="username" class="lux-label">Username</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <input id="username" type="text" name="username" value="{{ old('username') }}"
                           class="lux-input !pl-10 !py-3 bg-elevated" placeholder="mis. nontonbaik" autocomplete="username" required autofocus>
                </div>
                <p class="text-[11px] text-muted mt-1.5">Huruf, angka, titik, atau underscore (min. 3 karakter).</p>
            </div>

            <div>
                <label for="email" class="lux-label">Email</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           class="lux-input !pl-10 !py-3 bg-elevated" placeholder="nama@email.com" autocomplete="email" required>
                </div>
            </div>

            <div>
                <label for="password" class="lux-label">Password</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <input id="password" type="password" name="password"
                           class="lux-input !pl-10 !pr-11 !py-3 bg-elevated" placeholder="Minimal 6 karakter" autocomplete="new-password" required>
                    <button type="button" id="toggle-password" aria-label="Tampilkan password"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted hover:text-gold transition p-1">
                        <svg id="eye-open" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg id="eye-closed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div>
                <label for="password_confirmation" class="lux-label">Konfirmasi Password</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <input id="password_confirmation" type="password" name="password_confirmation"
                           class="lux-input !pl-10 !py-3 bg-elevated" placeholder="Ulangi password" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="btn-gold w-full !py-3.5 text-sm inline-flex items-center justify-center gap-2">
                <span>Daftar &amp; Mulai Beli Tiket</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
        </form>

        <p class="text-center text-xs text-muted mt-6">
            Dengan mendaftar Anda menyetujui syarat &amp; ketentuan COMS Luxury Cinema.
        </p>
    </div>
</div>

<script>
    const toggleBtn = document.getElementById('toggle-password');
    const pwdInput = document.getElementById('password');
    const eyeOpen = document.getElementById('eye-open');
    const eyeClosed = document.getElementById('eye-closed');

    toggleBtn?.addEventListener('click', () => {
        const isPassword = pwdInput.type === 'password';
        pwdInput.type = isPassword ? 'text' : 'password';
        eyeOpen.classList.toggle('hidden', isPassword);
        eyeClosed.classList.toggle('hidden', !isPassword);
    });

    const ComsToast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        background: '#17171B',
        color: '#F5F3EF',
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    });
    @if(session('success'))
    ComsToast.fire({ icon: 'success', title: @js(session('success')) });
    @endif
    @if(session('error'))
    ComsToast.fire({ icon: 'error', title: @js(session('error')) });
    @endif
    @if($errors->any())
    ComsToast.fire({ icon: 'error', title: @js($errors->first()) });
    @endif
</script>
</body>
</html>
