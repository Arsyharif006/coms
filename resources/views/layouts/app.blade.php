<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','Dashboard') - COMS Luxury Cinema</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @livewireStyles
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
<body class="bg-base" x-data="{ sidebarCollapsed: false }">
<div class="flex min-h-screen">
    <!-- SIDEBAR -->
    <aside :class="sidebarCollapsed ? 'w-20' : 'w-64'" class="bg-sidebar border-r border-borderdark flex flex-col transition-all duration-300 fixed h-screen z-30">
        <div class="p-5 flex items-center gap-3 border-b border-borderdark">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-gold to-gold-dark flex items-center justify-center shrink-0">
                <i data-lucide="clapperboard" class="w-5 h-5 text-black"></i>
            </div>
            <div x-show="!sidebarCollapsed">
                <h1 class="font-bold text-primarytext text-sm tracking-wide">COMS</h1>
                <p class="text-[11px] text-muted tracking-widest uppercase">Luxury Cinema</p>
            </div>
        </div>
        <nav class="flex-1 overflow-y-auto p-3 space-y-1">
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard')?'active':'' }}">
                <i data-lucide="layout-dashboard" class="w-5 h-5 shrink-0"></i><span x-show="!sidebarCollapsed">Dashboard</span>
            </a>
            @if(auth()->user()->isAdmin() || auth()->user()->hasRole(['ticketing_staff','supervisor']))
            <p x-show="!sidebarCollapsed" class="text-[10px] uppercase tracking-widest text-muted px-4 pt-4 pb-1">Ticketing</p>
            <a href="{{ route('ticketing.index') }}" class="sidebar-link {{ request()->routeIs('ticketing.*')?'active':'' }}"><i data-lucide="ticket" class="w-5 h-5 shrink-0"></i><span x-show="!sidebarCollapsed">Ticketing POS</span></a>
            <a href="{{ route('showtimes.index') }}" class="sidebar-link {{ request()->routeIs('showtimes.*')?'active':'' }}"><i data-lucide="calendar-clock" class="w-5 h-5 shrink-0"></i><span x-show="!sidebarCollapsed">Jadwal Tayang</span></a>
            <a href="{{ route('movies.index') }}" class="sidebar-link {{ request()->routeIs('movies.*')?'active':'' }}"><i data-lucide="film" class="w-5 h-5 shrink-0"></i><span x-show="!sidebarCollapsed">Movies</span></a>
            <a href="{{ route('studios.index') }}" class="sidebar-link {{ request()->routeIs('studios.*')?'active':'' }}"><i data-lucide="armchair" class="w-5 h-5 shrink-0"></i><span x-show="!sidebarCollapsed">Studios</span></a>
            <a href="{{ route('transactions.index') }}" class="sidebar-link {{ request()->routeIs('transactions.*')?'active':'' }}"><i data-lucide="receipt-text" class="w-5 h-5 shrink-0"></i><span x-show="!sidebarCollapsed">Transaksi</span></a>
            @endif
            @if(auth()->user()->isAdmin() || auth()->user()->hasRole('supervisor'))
            <p x-show="!sidebarCollapsed" class="text-[10px] uppercase tracking-widest text-muted px-4 pt-4 pb-1">Management</p>
            <a href="{{ route('employees.index') }}" class="sidebar-link {{ request()->routeIs('employees.*')?'active':'' }}"><i data-lucide="users" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Employees</span></a>
            <a href="{{ route('departments.index') }}" class="sidebar-link {{ request()->routeIs('departments.*')?'active':'' }}"><i data-lucide="building-2" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Departments</span></a>
            @endif
            @if(auth()->user()->isAdmin() || auth()->user()->hasRole(['supervisor','maintenance_staff']))
            <a href="{{ route('assets.index') }}" class="sidebar-link {{ request()->routeIs('assets.*')?'active':'' }}"><i data-lucide="package" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Assets</span></a>
            <a href="{{ route('maintenance.index') }}" class="sidebar-link {{ request()->routeIs('maintenance.*')?'active':'' }}"><i data-lucide="wrench" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Maintenance</span></a>
            @endif
            @if(auth()->user()->isAdmin() || auth()->user()->hasRole(['supervisor','inventory_staff','maintenance_staff']))
            <a href="{{ route('inventory-items.index') }}" class="sidebar-link {{ request()->routeIs('inventory-items.*')?'active':'' }}"><i data-lucide="boxes" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Inventory</span></a>
            <a href="{{ route('stock-transactions.index') }}" class="sidebar-link {{ request()->routeIs('stock-transactions.*')?'active':'' }}"><i data-lucide="arrow-left-right" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Stock Opname</span></a>
            @endif
            @if(auth()->user()->isAdmin() || auth()->user()->hasRole('supervisor'))
            <p x-show="!sidebarCollapsed" class="text-[10px] uppercase tracking-widest text-muted px-4 pt-4 pb-1">System</p>
            <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.*')?'active':'' }}"><i data-lucide="bar-chart-3" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Reports</span></a>
            @endif
            @if(auth()->user()->isAdmin())
            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*')?'active':'' }}"><i data-lucide="shield-check" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Users</span></a>
            @endif
            <a href="{{ route('settings') }}" class="sidebar-link {{ request()->routeIs('settings*')?'active':'' }}"><i data-lucide="settings" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Settings</span></a>
        </nav>
        <div class="p-3 border-t border-borderdark">
            <button @click="sidebarCollapsed = !sidebarCollapsed" class="sidebar-link w-full"><i data-lucide="chevrons-left" class="w-5 h-5"></i></button>
            <form action="{{ route('logout') }}" method="POST" data-confirm="Apakah Anda yakin ingin keluar dari sistem?" data-confirm-title="Konfirmasi Logout" data-confirm-btn="Ya, Logout">@csrf
                <button type="submit" class="sidebar-link w-full text-dangerx hover:!text-dangerx"><i data-lucide="log-out" class="w-5 h-5"></i><span x-show="!sidebarCollapsed">Logout</span></button>
            </form>
        </div>
    </aside>

    <!-- MAIN -->
    <div :class="sidebarCollapsed ? 'ml-20' : 'ml-64'" class="flex-1 min-w-0 transition-all duration-300 flex flex-col min-h-screen">
        <header class="bg-secondary/80 backdrop-blur border-b border-borderdark px-8 py-4 flex items-center justify-between sticky top-0 z-20">
            <div>
                <p class="text-xs text-muted">@yield('breadcrumb','Home / Dashboard')</p>
                <h2 class="text-xl font-semibold text-primarytext">@yield('title','Dashboard')</h2>
            </div>
            <div class="flex items-center gap-4">
                <button class="relative p-2 rounded-lg bg-card border border-borderdark hover:border-gold transition"><i data-lucide="bell" class="w-5 h-5 text-secondarytext"></i><span class="absolute top-1 right-1 w-2 h-2 bg-gold rounded-full"></span></button>
                <div class="flex items-center gap-3 pl-4 border-l border-borderdark">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-gold-light to-gold-dark flex items-center justify-center font-bold text-black">{{ substr(auth()->user()->name,0,1) }}</div>
                    <div class="hidden md:block"><p class="text-sm font-semibold">{{ auth()->user()->name }}</p><p class="text-xs text-gold">{{ auth()->user()->roles->first()->display_name ?? 'User' }}</p></div>
                </div>
            </div>
        </header>
        <main class="p-8 flex-1">@yield('content')</main>
    </div>
</div>
@livewireScripts
<script>
    lucide.createIcons();

    const ComsToast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        background: '#17171B',
        color: '#F5F3EF',
        customClass: {
            popup: 'border border-[#2B2927] shadow-2xl rounded-xl',
        },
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
    @if(session('warning'))
    ComsToast.fire({ icon: 'warning', title: @js(session('warning')) });
    @endif
    @if(session('info'))
    ComsToast.fire({ icon: 'info', title: @js(session('info')) });
    @endif
    @if($errors->any())
    ComsToast.fire({ icon: 'error', title: @js($errors->first()) });
    @endif

    // Global confirmation for delete / logout / destructive actions
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form.dataset.confirm && !form.dataset.confirmed) {
            e.preventDefault();
            Swal.fire({
                title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
                text: form.dataset.confirm,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: form.dataset.confirmBtn || 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#D65B5B',
                cancelButtonColor: '#2B2927',
                background: '#17171B',
                color: '#F5F3EF',
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        }
    });
</script>
@stack('scripts')
</body>
</html>