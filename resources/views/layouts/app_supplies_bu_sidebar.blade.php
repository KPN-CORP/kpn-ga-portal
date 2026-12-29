{{-- Layout E-Supplies Bisnis Unit: tampilan sama dengan E-Stationery (layouts/app_stock_sidebar), menunya dari SuppliesBuAkses --}}
@php
    $aksesBu    = \App\Support\SuppliesBuAkses::untuk(auth()->user());
    $judulModul = \App\Support\SuppliesBuAkses::judul(auth()->user());
    $menungguL1 = \App\Models\SuppliesBu\Permintaan::bawahan(auth()->id())->where('status', 'pending_l1')->count();
    $menungguAdmin = \App\Models\SuppliesBu\Permintaan::whereIn('id_area_kerja', $aksesBu->areaKelola)->where('status', 'pending_admin')->count();
    $menuKelola = array_filter([
        $aksesBu->pusat ? ['Superadmin Unit', 'fa-user-shield', route('supplies-bu.pengelola.index', 'superadmin'), request()->is('supplies-bu/pengelola/superadmin')] : null,
        $aksesBu->pusat || $aksesBu->unitSuper ? ['Admin Area', 'fa-id-badge', route('supplies-bu.pengelola.index', 'admin'), request()->is('supplies-bu/pengelola/admin')] : null,
        $aksesBu->pusat || $aksesBu->unitSuper ? ['Barang', 'fa-box', route('supplies-bu.barang.index'), request()->routeIs('supplies-bu.barang.*')] : null,
        ['Stok', 'fa-warehouse', route('supplies-bu.stok.index'), request()->is('supplies-bu/stok', 'supplies-bu/stok/awal')],
        $aksesBu->areaKelola ? ['Barang Masuk', 'fa-arrow-down', route('supplies-bu.stok.form', 'masuk'), request()->is('supplies-bu/stok/masuk')] : null,
        ['Laporan', 'fa-file-alt', route('supplies-bu.laporan.index'), request()->routeIs('supplies-bu.laporan.index')],
    ]);
    $menuUtama = array_filter([
        $aksesBu->pemohon || $aksesBu->pengelola() ? ['Permintaan Saya', 'fa-shopping-cart', route('supplies-bu.permintaan.index'), request()->routeIs('supplies-bu.permintaan.*'), 0] : null,
        $aksesBu->atasan ? ['Approval L1', 'fa-user-check', route('supplies-bu.approval.l1.index'), request()->routeIs('supplies-bu.approval.l1.*'), $menungguL1] : null,
        $aksesBu->pengelola() ? ['Approval Admin', 'fa-check-double', route('supplies-bu.approval.admin.index'), request()->routeIs('supplies-bu.approval.admin.*'), $menungguAdmin] : null,
        // Paling bawah, sama dengan modul lain
        $aksesBu->pengelola() ? ['Dashboard Grafik', 'fa-chart-pie', route('supplies-bu.laporan.grafik'), request()->routeIs('supplies-bu.laporan.grafik'), 0] : null,
    ]);
    $peranBu = match (true) {
        $aksesBu->pusat              => 'Superadmin GA',
        $aksesBu->unitSuper !== []   => 'Superadmin Unit',
        $aksesBu->areaKelola !== []  => 'Admin Area',
        default                      => 'User',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>GA Portal - {{ $judulModul }}<?php echo $__env->hasSection('title') ? ' - ' . $__env->yieldContent('title') : ''; ?></title>
    <link rel="shortcut icon" href="{{ asset('KPN123.png') }}" type="image/x-icon">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>

    <style>
        :root{
            --accent: 59 130 246;      /* blue-500 */
            --accent-dark: 37 99 235;  /* blue-600 */
            --ink: 30 41 59;           /* slate-800 */
            --navy: 30 41 59;          /* slate-800 - panel dropdown */
            --navy-deep: 15 23 42;     /* slate-900 */
        }
        /* STANDAR: zoom hanya untuk desktop lebar (>=1280px); di tab & hp ukuran asli agar teks terbaca */
        @media (min-width: 1280px) { html { zoom: 0.8; } }
        body { font-family: 'Inter', sans-serif; background-color: #f7f8fa; color: rgb(var(--ink)); }

        .soft-border { border-color: rgba(226,232,240,0.7) !important; }
        .soft-border-bottom { border-bottom-color: rgba(226,232,240,0.7) !important; }
        .soft-border-top { border-top-color: rgba(226,232,240,0.7) !important; }
        .soft-shadow { box-shadow: 0 1px 2px rgba(15,23,42,0.04), 0 4px 12px rgba(15,23,42,0.04); }
        .soft-shadow-sidebar { box-shadow: 1px 0 0 rgba(15,23,42,0.04), 6px 0 24px rgba(15,23,42,0.03); }

        /* Sidebar */
        .sidebar { transition: transform .3s cubic-bezier(.4,0,.2,1); border-right: 1px solid rgba(226,232,240,0.7); }
        @media (max-width: 1023px) { .sidebar { transform: translateX(-100%); z-index: 60; width: 16rem !important; } .sidebar.active { transform: translateX(0); } }

        .brand-badge{
            background: linear-gradient(135deg, rgba(var(--accent)/0.12), rgba(var(--accent)/0.04));
            border: 1px solid rgba(var(--accent)/0.15);
        }

        .nav-label{ letter-spacing:.08em; white-space:nowrap; }

        .sidebar-link{
            position: relative;
            min-height: 2.75rem;
            transition: background-color .2s ease, color .2s ease, transform .2s ease;
        }
        .dropdown-toggle{ min-height: 2.75rem; }
        .sidebar-link:hover{ background-color: rgba(248,250,252,0.9); transform: translateX(2px); }
        .sidebar-link i{ transition: color .2s ease, transform .2s ease; }
        .sidebar-link.active{
            background: linear-gradient(90deg, rgba(var(--accent)/0.10), rgba(var(--accent)/0.02));
            color: rgb(var(--accent-dark));
            font-weight: 600;
        }
        .sidebar-link.active::before{
            content:"";
            position:absolute; left:0; top:8px; bottom:8px; width:3px; border-radius:4px;
            background: rgb(var(--accent-dark));
        }
        .sidebar-link.active i{ color: rgb(var(--accent-dark)); }

        .badge-count{
            background: linear-gradient(135deg,#ef4444,#dc2626);
            box-shadow: 0 2px 6px rgba(239,68,68,.35);
        }

        /* Dropdown group - gaya panel navy seperti DRMS */
        .nav-group{ position: relative; border-radius: .75rem; overflow: hidden; transition: background-color .3s ease, box-shadow .3s ease; }
        .nav-group.open{
            background: linear-gradient(180deg, rgb(var(--navy)), rgb(var(--navy-deep)));
            box-shadow: 0 8px 20px rgba(15,23,42,.25);
        }

        .dropdown-toggle{ cursor:pointer; user-select:none; transition: background-color .2s ease, color .2s ease; }
        .dropdown-toggle:hover{ background-color: rgba(248,250,252,0.9); }
        .dropdown-toggle i, .dropdown-toggle span{ transition: color .2s ease; }
        .nav-group.open .dropdown-toggle{ background-color: transparent; }
        .nav-group.open .dropdown-toggle:hover{ background-color: rgba(255,255,255,.06); }
        .nav-group.open .dropdown-toggle i,
        .nav-group.open .dropdown-toggle span{ color: #fff; }
        .dropdown-toggle .fa-chevron-down{ transition: transform .25s ease; color: rgb(148 163 184); }
        .nav-group.open .fa-chevron-down{ transform: rotate(180deg); color: #fff; }

        .dropdown-content{ overflow:hidden; transition: max-height .3s ease, opacity .25s ease; opacity: 0; }
        .dropdown-content.open{ max-height: 600px; opacity: 1; }
        .dropdown-content.closed{ max-height: 0 !important; opacity: 0; }

        .dropdown-child .sidebar-link{
            font-size:.875rem; padding:.55rem 1rem .55rem 2.6rem;
            color: rgba(255,255,255,.65);
        }
        .dropdown-child .sidebar-link:hover{ background-color: rgba(255,255,255,.06); color:#fff; transform:none; }
        .dropdown-child .sidebar-link i{ color: rgba(255,255,255,.45); }
        .dropdown-child .sidebar-link.active{
            background: rgba(255,255,255,.1);
            color: #fff; font-weight: 600;
        }
        .dropdown-child .sidebar-link.active::before{ background: rgb(96 165 250); }
        .dropdown-child .sidebar-link.active i{ color: rgb(96 165 250); }

        .overlay{ display:none; position:fixed; inset:0; background: rgba(15,23,42,.25); backdrop-filter: blur(1px); z-index:50; }
        .overlay.active{ display:block; }

        .avatar-ring{
            background: linear-gradient(135deg, rgba(var(--accent)/0.14), rgba(var(--accent)/0.05));
            border: 1px solid rgba(var(--accent)/0.18);
        }

        /* Tombol mobile mengambang (pengganti header) */
        .mobile-toggle{
            position: fixed; top: 1rem; left: 1rem; z-index: 55;
            width: 2.75rem; height: 2.75rem; border-radius: .75rem;
            background: #fff; display:flex; align-items:center; justify-content:center;
            box-shadow: 0 2px 8px rgba(15,23,42,.12);
        }
        @media (min-width: 1024px){ .mobile-toggle{ display:none; } }

        /* Profile & logout popup */
        .profile-menu{
            position:absolute; left: .75rem; right: .75rem; bottom: calc(100% + .5rem);
            transition: opacity .18s ease, transform .18s ease;
        }

        ::-webkit-scrollbar{ width:6px; }
        ::-webkit-scrollbar-thumb{ background: rgba(148,163,184,.4); border-radius: 999px; }
    </style>
    <style>[x-cloak]{display:none !important}</style>
    @stack('styles')
    @include('layouts.partials.sidebar-enhance')
    {{-- Dimuat paling akhir agar urutan cascade sama seperti CDN (utilitas menimpa CSS kustom) --}}
    @vite('resources/css/app.css')
</head>
<body>
    <div id="overlay" class="overlay"></div>

    <button id="sidebar-toggle" class="mobile-toggle text-gray-600">
        <i class="fas fa-bars text-lg"></i>
    </button>

    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="sidebar w-64 bg-white fixed h-full soft-shadow-sidebar flex flex-col overflow-hidden"
               x-data="sidebarComponent()" x-init="initSidebar()">

            <!-- Logo -->
            <div class="p-5 shrink-0 soft-border-bottom border-b flex items-center gap-2">
                <div class="flex items-center space-x-3 min-w-0">
                    <div class="brand-badge w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                        <img src="{{ asset('KPN123.png') }}" alt="Logo" class="w-6 h-6">
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-lg font-bold text-gray-800 leading-tight truncate">GA Portal</h1>
                        <p class="text-xs text-gray-500 tracking-wide truncate">{{ $judulModul }}</p>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 min-h-0 overflow-y-auto p-3">
                <p class="mt-2 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Navigation</p>
                <ul class="space-y-1">

                    {{-- Dashboard GA --}}
                    <li>
                        {{-- [UBAH] tooltip diseragamkan: "Dashboard GA" -> "GA Portal" --}}
                        <a href="{{ route('dashboard') }}" title="GA Portal"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="fas fa-home w-5 mr-3 text-gray-400"></i>
                            <span>GA Portal</span>
                        </a>
                    </li>

                    @if($aksesBu->pengelola())
                    <li class="nav-group" :class="{ open: openGroup === 'management' }">
                        <div @click="toggleGroup('management')" title="Management"
                             class="dropdown-toggle flex items-center justify-between p-3 rounded-lg text-gray-700">
                            <div class="flex items-center">
                                <i class="fas fa-cog w-5 mr-3 text-gray-400"></i>
                                <span class="font-medium">Management</span>
                            </div>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </div>
                        <div class="dropdown-content" :class="openGroup === 'management' ? 'open' : 'closed'">
                            <ul class="dropdown-child space-y-1 pb-2">
                                @foreach($menuKelola as [$nama, $ikon, $url, $aktif])
                                <li>
                                    <a href="{{ $url }}" class="sidebar-link flex items-center rounded-lg {{ $aktif ? 'active' : '' }}">
                                        <i class="fas {{ $ikon }} w-4 mr-3"></i>
                                        <span>{{ $nama }}</span>
                                    </a>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                    @endif

                    @foreach($menuUtama as [$nama, $ikon, $url, $aktif, $jumlah])
                    <li>
                        <a href="{{ $url }}" title="{{ $nama }}"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 relative {{ $aktif ? 'active' : '' }}">
                            <i class="fas {{ $ikon }} w-5 mr-3 text-gray-400"></i>
                            <span>{{ $nama }}</span>
                            @if($jumlah > 0)
                                <span class="badge-count ml-auto text-white text-xs rounded-full px-2 py-0.5">{{ $jumlah }}</span>
                            @endif
                        </a>
                    </li>
                    @endforeach
                </ul>
            </nav>

            <!-- User Profile + Logout -->
            <div class="relative shrink-0 p-3 soft-border-top border-t bg-white"
                 x-data="{ openProfile: false }" @click.outside="openProfile = false">

                <div x-show="openProfile" x-cloak x-transition
                     class="profile-menu bg-white soft-shadow rounded-lg soft-border border py-2 z-50">
                    <div class="px-4 py-2 text-sm text-gray-500 soft-border-bottom border-b">
                        <p class="font-medium text-gray-700">{{ auth()->user()->name ?? '-' }}</p>
                        <p class="text-xs">{{ auth()->user()->email ?? '-' }}</p>
                    </div>
                    <a href="{{ route('logout') }}"
                       onclick="event.preventDefault(); document.getElementById('logout-form-profile').submit();"
                       class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-50 transition">
                        <i class="fas fa-sign-out-alt mr-3 text-gray-500"></i>Keluar
                    </a>
                    <form id="logout-form-profile" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
                </div>

                <button @click="openProfile = !openProfile" class="w-full flex items-center space-x-3 p-1 rounded-lg hover:bg-gray-50 transition">
                    <div class="avatar-ring w-10 h-10 rounded-full flex items-center justify-center shrink-0">
                        <span class="font-semibold text-blue-600 text-sm">
                            {{ strtoupper(substr(auth()->user()->username ?? 'AD', 0, 2)) }}
                        </span>
                    </div>
                    <div class="min-w-0 text-left flex-1">
                        <h3 class="font-medium text-gray-800 truncate">{{ auth()->user()->name ?? 'User' }}</h3>
                        <p class="text-xs text-gray-500">
                            {{ $peranBu }}
                        </p>
                    </div>
                    <i class="fas fa-ellipsis-vertical text-gray-400 text-sm"></i>
                </button>
            </div>
        </aside>

        <!-- Main Content (header dihapus, sama seperti DRMS) -->
        <div class="flex-1 min-w-0 ml-0 lg:ml-64 transition-all duration-300">
            <main class="p-6 pt-20 md:pt-6">
                @hasSection('breadcrumb')
                    <div class="text-sm text-gray-500 mb-4">@yield('breadcrumb')</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            window.sidebarComponent = function() {
                return {
                    // Accordion: hanya satu group yang bisa terbuka ('management' | null)
                    openGroup: null,

                    initSidebar() {
                        if (/\/supplies-bu\/(pengelola|barang|stok|laporan(?!\/grafik))/.test(window.location.pathname)) this.openGroup = 'management';
                    },

                    toggleGroup(name) {
                        this.openGroup = this.openGroup === name ? null : name;
                    },
                }
            }
        });

        const sidebarEl = document.querySelector('.sidebar');
        const overlayEl = document.getElementById('overlay');

        document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
            sidebarEl.classList.toggle('active');
            overlayEl.classList.toggle('active');
            document.body.style.overflow = sidebarEl.classList.contains('active') ? 'hidden' : '';
        });

        overlayEl.addEventListener('click', () => {
            sidebarEl.classList.remove('active');
            overlayEl.classList.remove('active');
            document.body.style.overflow = '';
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                sidebarEl.classList.remove('active');
                overlayEl.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        document.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) {
                    sidebarEl.classList.remove('active');
                    overlayEl.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    </script>

    @include('stock-ctl.partials.table-sort')
    @stack('scripts')
</body>
</html>