<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>GA Portal - Driver<?php echo $__env->hasSection('title') ? ' - ' . $__env->yieldContent('title') : ''; ?></title>
    <link rel="shortcut icon" href="{{ asset('KPN123.png') }}" type="image/x-icon">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>

    <style>
        :root{
            --accent: 59 130 246;      /* blue-500 */
            --accent-dark: 37 99 235;  /* blue-600 */
            --ink: 30 41 59;           /* slate-800 */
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

        [x-cloak]{ display:none !important; }

        /* ===== Driver UI kit (dipakai layout ini + halaman driver di dalamnya) ===== */


        .drv-ico{ width:2rem; height:2rem; border-radius:.6rem; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; }


        /* Banner halaman: warna lembut/transparan, teks gelap (profesional) */
        .drv-page-head{
            position:relative; overflow:hidden; border-radius:1rem; padding:1.25rem 1.5rem;
            color:#0f172a;
            background: rgba(37,99,235,.06);
            border: 1px solid rgba(37,99,235,.14);
        }
        .drv-page-head .text-blue-100{ color:#64748b !important; }
        .drv-page-head .text-white{ color:#0f172a !important; }
        .drv-page-head .drv-btn.bg-white{
            background:#fff; color:#1d4ed8; border:1px solid rgba(37,99,235,.25);
        }
        .drv-page-head .drv-btn.bg-white:hover{ background:#eff6ff; box-shadow:none; }
        .drv-card{
            background:#fff; border:1px solid rgba(226,232,240,.9); border-radius:1rem;
            box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 6px 16px rgba(15,23,42,.04);
        }
        .drv-chip{
            display:inline-flex; align-items:center; gap:.35rem; padding:.2rem .65rem;
            border-radius:999px; font-size:.72rem; font-weight:600; line-height:1.1rem; white-space:nowrap;
        }
        .drv-btn{
            display:inline-flex; align-items:center; justify-content:center; gap:.45rem;
            padding:.55rem 1rem; border-radius:.75rem; font-size:.8rem; font-weight:600;
            transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
        }
        .drv-btn:hover{ transform: translateY(-1px); box-shadow: 0 6px 14px rgba(15,23,42,.12); }
        .drv-btn:active{ transform: translateY(0); }
        @keyframes drv-pulse{ 0%,100%{ opacity:1 } 50%{ opacity:.45 } }
        .drv-pulse{ animation: drv-pulse 1.6s ease-in-out infinite; }

        ::-webkit-scrollbar{ width:6px; }
        ::-webkit-scrollbar-thumb{ background: rgba(148,163,184,.4); border-radius: 999px; }
    </style>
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
        <!-- Sidebar Driver -->
        <aside class="sidebar w-64 bg-white fixed h-full soft-shadow-sidebar flex flex-col overflow-hidden">

            <!-- Logo -->
            <div class="p-5 shrink-0 soft-border-bottom border-b flex items-center gap-2">
                <div class="flex items-center space-x-3 min-w-0">
                    <div class="brand-badge w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                        <img src="{{ asset('KPN123.png') }}" alt="Logo" class="w-6 h-6">
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-lg font-bold text-gray-800 leading-tight truncate">GA Portal</h1>
                        <p class="text-xs text-gray-500 tracking-wide">General Affairs</p>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 min-h-0 overflow-y-auto p-3">
                <p class="mt-2 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Navigation</p>
                <ul class="space-y-1">
                    {{-- Dashboard --}}
                    <li>
                        {{-- [UBAH] tooltip diseragamkan: "Dashboard" -> "GA Portal" --}}
                        <a href="{{ route('dashboard') }}" title="GA Portal"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="fas fa-home w-5 mr-3 text-gray-400"></i>
                            <span>GA Portal</span>
                        </a>
                    </li>
                </ul>

                <p class="mt-5 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Perjalanan</p>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('drms.driver.dashboard') }}" title="Jadwal Aktif"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('drms.driver.dashboard') ? 'active' : '' }}">
                            <i class="fas fa-calendar-check w-5 mr-3 text-gray-400"></i>
                            <span>Jadwal Aktif</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('drms.driver.dashboard') }}?date={{ now()->format('Y-m-d') }}" title="History"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700">
                            <i class="fas fa-history w-5 mr-3 text-gray-400"></i>
                            <span>History</span>
                        </a>
                    </li>
                </ul>

                @php
                    // Badge jumlah item (pengeluaran + BBM/Charging) yang belum diajukan reimburse.
                    $drvUnclaimed = 0;
                    if (auth()->user() && auth()->user()->driver) {
                        try {
                            $drvUnclaimed = app(\App\Services\Drms\ReimbursementService::class)
                                ->unclaimedSummary(auth()->user()->driver)['count'];
                        } catch (\Throwable $e) { $drvUnclaimed = 0; }
                    }
                @endphp

                <p class="mt-5 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">BBM / Charger</p>
                <ul class="space-y-1">
                    {{-- Driver bisa isi tanpa perjalanan; data ini otomatis bisa diajukan reimburse --}}
                    <li>
                        <a href="{{ route(config('ocr.driver_default', true) ? 'drms.ocr_fuel_logs.create' : 'drms.fuel-logs.create') }}" title="Isi BBM/Charger"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('drms.fuel-logs.create', 'drms.ocr_fuel_logs.create') ? 'active' : '' }}">
                            <i class="fas fa-gas-pump w-5 mr-3 text-gray-400"></i>
                            <span>Isi BBM/Charger</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('drms.fuel-logs.index') }}" title="Riwayat BBM"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('drms.fuel-logs.index', 'drms.fuel-logs.show', 'drms.fuel-logs.edit') ? 'active' : '' }}">
                            <i class="fas fa-list w-5 mr-3 text-gray-400"></i>
                            <span>Riwayat BBM</span>
                        </a>
                    </li>
                </ul>

                <p class="mt-5 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Biaya & Reimburse</p>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('drms.driver.expenses.index') }}" title="Pengeluaran (tol, parkir, dll)"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('drms.driver.expenses.*') ? 'active' : '' }}">
                            <i class="fas fa-receipt w-5 mr-3 text-gray-400"></i>
                            <span>Pengeluaran</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('drms.driver.reimbursements.index') }}" title="Pengajuan Reimburse"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('drms.driver.reimbursements.*') ? 'active' : '' }}">
                            <i class="fas fa-file-invoice-dollar w-5 mr-3 text-gray-400"></i>
                            <span>Reimburse</span>
                            @if($drvUnclaimed > 0)
                                <span class="ml-auto bg-blue-600 text-white text-[10px] font-bold rounded-full px-2 py-0.5" title="{{ $drvUnclaimed }} item belum diajukan">{{ $drvUnclaimed }}</span>
                            @endif
                        </a>
                    </li>
                </ul>

                <p class="mt-5 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Kendaraan</p>
                <ul class="space-y-1">
                    {{-- Pengajuan Servis Rutin & Perbaikan oleh driver --}}
                    <li>
                        <a href="{{ route('drms.driver.service.index') }}" title="Servis & Perbaikan"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('drms.driver.service.*') ? 'active' : '' }}">
                            <i class="fas fa-screwdriver-wrench w-5 mr-3 text-gray-400"></i>
                            <span>Servis & Perbaikan</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- User Profile + Logout -->
            <div class="relative shrink-0 p-3 soft-border-top border-t bg-white"
                 x-data="{ openProfile: false }" @click.outside="openProfile = false">

                <div x-show="openProfile" x-transition x-cloak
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
                            {{ strtoupper(substr(auth()->user()->name ?? 'DR', 0, 2)) }}
                        </span>
                    </div>
                    <div class="min-w-0 text-left flex-1">
                        <h3 class="font-medium text-gray-800 truncate">{{ auth()->user()->name ?? 'Driver' }}</h3>
                        <p class="text-xs text-gray-500 truncate">Driver</p>
                    </div>
                    <i class="fas fa-ellipsis-vertical text-gray-400 text-sm"></i>
                </button>
            </div>
        </aside>

        <!-- Main Content (header dihapus) -->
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

    @stack('scripts')
</body>
</html>