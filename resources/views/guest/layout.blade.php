<!DOCTYPE html>
<html lang="id" class="scroll-smooth overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'COMS Luxury Cinema')</title>
    @vite(['resources/css/app.css'])
    @stack('styles')
    {{-- Penanganan gambar poster: bila /storage/... gagal (symlink belum ada di production),
         coba rute /poster/{id}, lalu URL eksternal cadangan dari poster-fallback.json --}}
    <script>
        (function () {
            var externalMap = null;
            var loadingMap = null;
            var placeholder = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="450"><rect width="300" height="450" fill="#17171B"/><text x="150" y="235" fill="#D4AF65" font-family="Georgia,serif" font-size="30" font-weight="bold" text-anchor="middle">COMS</text></svg>');

            function loadMap(cb) {
                if (externalMap) return cb();
                if (!loadingMap) {
                    loadingMap = fetch('/poster-fallback.json', { cache: 'no-cache' })
                        .then(function (r) { return r.ok ? r.json() : {}; })
                        .then(function (j) { externalMap = j || {}; })
                        .catch(function () { externalMap = {}; })
                        .then(cb);
                } else {
                    loadingMap.then(cb);
                }
            }

            document.addEventListener('error', function (e) {
                var img = e.target;
                if (!img || img.tagName !== 'IMG') return;
                var id = img.dataset.posterId;
                if (!id) {
                    var m = /\/posters\/(\d+)\.jpg/.exec(img.currentSrc || img.src || '');
                    if (!m) return;
                    id = m[1];
                    img.dataset.posterId = id;
                }
                var stage = img.dataset.posterStage || 'storage';

                if (stage === 'storage') {
                    img.dataset.posterStage = 'route';
                    img.src = '/poster/' + id;
                } else if (stage === 'route') {
                    img.dataset.posterStage = 'external';
                    loadMap(function () {
                        img.src = externalMap[id] || placeholder;
                    });
                } else if (stage === 'external') {
                    img.dataset.posterStage = 'done';
                    img.src = placeholder;
                }
            }, true);
        })();
    </script>
</head>
<body class="bg-base text-primarytext min-h-screen flex flex-col overflow-x-hidden selection:bg-gold selection:text-black" style="background: radial-gradient(ellipse at top, #1A1920 0%, #0B0B0D 55%);">

{{-- ============ NAVBAR ============ --}}
<header class="sticky top-0 z-40 border-b border-borderdark/80 bg-[#0B0B0D]/85 backdrop-blur-xl print:hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 md:h-[72px] flex items-center justify-between gap-4">
        {{-- Brand --}}
        <a href="{{ route('guest.home') }}" class="flex items-center gap-3 shrink-0 group">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-gold-light via-gold to-gold-dark flex items-center justify-center shadow-lg shadow-gold/20 group-hover:scale-105 transition-transform">
                <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                </svg>
            </div>
            <div class="leading-none">
                <div class="flex items-center gap-1.5">
                    <span class="font-bold tracking-wider text-base text-primarytext">COMS</span>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-gold/15 text-gold border border-gold/30 uppercase tracking-wider">XXI</span>
                </div>
                <p class="text-[9px] text-gold tracking-[0.28em] uppercase mt-1">Luxury Cinema</p>
            </div>
        </a>

        {{-- Desktop Navigation --}}
        <nav class="hidden md:flex items-center gap-1 text-sm">
            <a href="{{ route('guest.home') }}#now-showing"
               class="px-3.5 py-2 rounded-lg transition {{ request()->routeIs('guest.home') ? 'text-gold bg-gold/10 font-semibold' : 'text-secondarytext hover:text-primarytext hover:bg-elevated/60' }}">
                Sedang Tayang
            </a>
            <a href="{{ route('guest.home') }}#coming-soon"
               class="px-3.5 py-2 rounded-lg text-secondarytext hover:text-primarytext hover:bg-elevated/60 transition">
                Segera Tayang
            </a>
            <a href="{{ route('guest.home') }}#experiences"
               class="px-3.5 py-2 rounded-lg text-secondarytext hover:text-primarytext hover:bg-elevated/60 transition">
                Studio
            </a>
            <a href="{{ route('guest.index') }}"
               class="px-3.5 py-2 rounded-lg transition inline-flex items-center gap-1.5 {{ request()->routeIs('guest.index') ? 'text-gold bg-gold/10 font-semibold border border-gold/30' : 'text-secondarytext hover:text-gold hover:bg-elevated/60' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                </svg>
                Cek Tiket &amp; Kursi
            </a>
        </nav>

        {{-- Right Actions --}}
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('guest.index') }}"
               class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-gold/10 text-gold border border-gold/30 hover:bg-gold hover:text-black transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                Lacak Struk
            </a>

            @auth('customer')
                <a href="{{ route('purchase.my') }}"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-elevated border border-borderdark text-secondarytext hover:text-gold hover:border-gold/50 transition">
                    <svg class="w-3.5 h-3.5 text-gold" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                    </svg>
                    Tiket Saya
                </a>
                <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-gold/10 text-gold border border-gold/30 max-w-[140px] truncate">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    {{ auth('customer')->user()->username }}
                </span>
                <form method="POST" action="{{ route('user.logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="btn-dark !py-2 !px-3.5 text-xs sm:text-sm">Keluar</button>
                </form>
            @endauth

            {{-- Mobile Menu Toggle --}}
            <button type="button" id="mobile-nav-toggle" aria-label="Buka Menu"
                    class="md:hidden p-2 rounded-lg bg-elevated border border-borderdark text-secondarytext hover:text-gold transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile Dropdown --}}
    <div id="mobile-nav-menu" class="hidden md:hidden border-t border-borderdark bg-[#111114]/95 px-4 py-3 space-y-1 text-sm">
        <a href="{{ route('guest.home') }}#now-showing" class="block px-3 py-2.5 rounded-lg text-secondarytext hover:text-gold hover:bg-elevated">Sedang Tayang</a>
        <a href="{{ route('guest.home') }}#coming-soon" class="block px-3 py-2.5 rounded-lg text-secondarytext hover:text-gold hover:bg-elevated">Segera Tayang</a>
        <a href="{{ route('guest.home') }}#experiences" class="block px-3 py-2.5 rounded-lg text-secondarytext hover:text-gold hover:bg-elevated">Studio &amp; Pengalaman</a>
        <a href="{{ route('guest.index') }}" class="block px-3 py-2.5 rounded-lg font-semibold {{ request()->routeIs('guest.index') ? 'text-gold bg-gold/10' : 'text-gold hover:bg-elevated' }}">Cek Tiket &amp; Kursi</a>
        @auth('customer')
        <a href="{{ route('purchase.my') }}" class="block px-3 py-2.5 rounded-lg text-gold font-semibold hover:bg-elevated">Tiket Saya ({{ auth('customer')->user()->username }})</a>
        <form method="POST" action="{{ route('user.logout') }}">
            @csrf
            <button type="submit" class="w-full text-left px-3 py-2.5 rounded-lg text-secondarytext hover:text-gold hover:bg-elevated">Keluar</button>
        </form>
        @else
        <a href="{{ route('login') }}" class="block px-3 py-2.5 rounded-lg text-secondarytext hover:text-gold hover:bg-elevated">Portal Login Petugas</a>
        @endauth
    </div>
</header>

{{-- ============ KONTEN ============ --}}
<main class="flex-1 w-full overflow-x-hidden">
    @yield('content')
</main>

{{-- ============ FOOTER ============ --}}
<footer class="border-t border-borderdark bg-[#0D0D10] mt-20 print:hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-10 text-sm">
        {{-- Brand Info --}}
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-gold-light via-gold to-gold-dark flex items-center justify-center shadow-lg shadow-gold/15">
                    <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                    </svg>
                </div>
                <div class="leading-none">
                    <p class="font-bold tracking-wider text-base">COMS</p>
                    <p class="text-[9px] text-gold tracking-[0.28em] uppercase mt-1">Luxury Cinema</p>
                </div>
            </div>
            <p class="text-muted text-xs leading-relaxed">
                Destinasi sinema premium dengan standar proyeksi 4K Laser, tata suara imersif, serta kenyamanan studio Regular, VIP Recliner, dan IMAX.
            </p>
            <div class="flex flex-wrap gap-1.5 pt-1">
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-borderdark text-secondarytext">4K LASER</span>
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-borderdark text-secondarytext">DOLBY ATMOS</span>
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-gold/30 text-gold">IMAX</span>
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-elevated border border-gold/30 text-gold">VIP</span>
            </div>
        </div>

        {{-- Navigasi --}}
        <div>
            <p class="font-semibold mb-4 text-gold text-xs uppercase tracking-[0.2em]">Navigasi</p>
            <ul class="space-y-2.5 text-secondarytext text-xs sm:text-sm">
                <li><a href="{{ route('guest.home') }}#now-showing" class="hover:text-gold transition">Sedang Tayang (Now Playing)</a></li>
                <li><a href="{{ route('guest.home') }}#coming-soon" class="hover:text-gold transition">Segera Tayang (Coming Soon)</a></li>
                <li><a href="{{ route('guest.index') }}" class="hover:text-gold transition">Cek Tiket &amp; Peta Kursi</a></li>
                @auth('customer')
                <li><a href="{{ route('purchase.my') }}" class="hover:text-gold transition">Tiket Saya</a></li>
                @else
                <li><a href="{{ route('user.login') }}" class="hover:text-gold transition">Masuk / Daftar Pelanggan</a></li>
                @endauth
                <li><a href="{{ route('login') }}" class="hover:text-gold transition">Portal Login Petugas</a></li>
            </ul>
        </div>

        {{-- Pengalaman & Layanan --}}
        <div>
            <p class="font-semibold mb-4 text-gold text-xs uppercase tracking-[0.2em]">Pengalaman Studio</p>
            <ul class="space-y-2.5 text-secondarytext text-xs sm:text-sm">
                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-gold"></span> Studio Regular 2D</li>
                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-gold"></span> VIP Leather Recliner</li>
                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-gold"></span> IMAX Giant Screen</li>
                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-gold"></span> Transaksi Cash, Debit &amp; QRIS</li>
            </ul>
        </div>

        {{-- Lokasi & Kontak --}}
        <div>
            <p class="font-semibold mb-4 text-gold text-xs uppercase tracking-[0.2em]">Lokasi &amp; Jam Buka</p>
            <ul class="space-y-2.5 text-secondarytext text-xs sm:text-sm">
                <li class="text-primarytext font-medium">COMS Grand Theatre</li>
                <li class="text-muted">Jl. Bioskop Mewah No. 1, Lantai 3</li>
                <li class="text-muted">Buka Setiap Hari: 10:00 – 23:00 WIB</li>
                <li class="pt-1 text-gold font-mono text-xs">(021) 555-0199 • halo@comscinema.local</li>
            </ul>
        </div>
    </div>

    <div class="border-t border-borderdark/80 bg-black/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 text-xs text-muted flex flex-wrap justify-between items-center gap-2">
            <span>© {{ date('Y') }} COMS Luxury Cinema. Seluruh hak cipta dilindungi.</span>
            <span class="text-[11px]">Cinema Operational Management System</span>
        </div>
    </div>
</footer>

<script>
    document.getElementById('mobile-nav-toggle')?.addEventListener('click', function () {
        document.getElementById('mobile-nav-menu')?.classList.toggle('hidden');
    });
</script>
@stack('scripts')
</body>
</html>
