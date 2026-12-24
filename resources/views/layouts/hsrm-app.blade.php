<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>HSR Management - @yield('title')</title>
    <link rel="shortcut icon" href="{{ asset('KPN123.png') }}" type="image/x-icon">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        :root{
            --accent: 59 130 246;      /* blue-500 */
            --accent-dark: 37 99 235;  /* blue-600 */
            --ink: 30 41 59;           /* slate-800 */
            --navy: 30 41 59;          /* slate-800 - panel dropdown */
            --navy-deep: 15 23 42;     /* slate-900 */
        }
        [x-cloak] { display: none !important; }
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

        /* Dropdown group - gaya panel navy seperti referensi */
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

        /* Status badge */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-verified { background: #d1fae5; color: #059669; }
        .status-rejected { background: #fee2e2; color: #dc2626; }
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

    @php
        // $isAdmin     = admin ATAU superadmin (boleh aksi tulis & approve)
        // $canViewAll  = admin, superadmin, ATAU management (lihat semua area)
        $isAdmin = \App\Helpers\HsrmRole::isAdmin();
        $canViewAll = \App\Helpers\HsrmRole::canViewAll();

        // Status dropdown "Management" (admin) / "My Quota" (PIC) dihitung di server
        // supaya tidak ada flicker (menu sempat kelihatan terbuka/tertutup) saat refresh.
        $quotaGroupActive = request()->routeIs([
            'hsrm.admin.quotas.*',
            'hsrm.certificate-types.*',
            'hsrm.equipment-types.*',
            'hsrm.logs.*',
        ]);

        // Nama group yang harus otomatis terbuka saat load, tergantung role
        $openGroupInit = null;
        if ($quotaGroupActive) {
            $openGroupInit = $canViewAll ? 'management' : 'quota';
        }
    @endphp

    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="sidebar w-64 bg-white fixed h-full soft-shadow-sidebar flex flex-col overflow-hidden"
               x-data="sidebarComponent({{ $openGroupInit ? "'{$openGroupInit}'" : 'null' }})">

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

            @php
                // Badge PIC di area miliknya (bukan total semua area):
                //   merah = Revision (perlu diperbaiki), abu-abu = Pending (menunggu approval).
                // Satu query per tabel (dikelompokkan per status) karena jalur ke DB lambat.
                $revCert = $revEq = $pendCert = $pendEq = 0;
                if (!$canViewAll) {
                    $revAreaIds = auth()->user()->hsrmAreas->pluck('id_area_kerja');
                    if ($revAreaIds->isNotEmpty()) {
                        $hitungStatus = fn ($model) => $model::whereIn('area_id', $revAreaIds)
                            ->whereIn('status_verif', ['revision', 'pending'])
                            ->groupBy('status_verif')->selectRaw('status_verif, COUNT(*) AS n')->pluck('n', 'status_verif');
                        $sc = $hitungStatus(\App\Models\HSRM\HsrmCertificate::class);
                        $se = $hitungStatus(\App\Models\HSRM\HsrmEquipment::class);
                        $revCert = (int) ($sc['revision'] ?? 0);  $pendCert = (int) ($sc['pending'] ?? 0);
                        $revEq   = (int) ($se['revision'] ?? 0);  $pendEq   = (int) ($se['pending'] ?? 0);
                    }
                }
            @endphp

            <!-- Navigation -->
            <nav class="flex-1 min-h-0 overflow-y-auto p-3">
                <p class="mt-2 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Navigation</p>
                <ul class="space-y-1">
                    <li>
                        {{-- [UBAH] teks menu tetap "HOME"; tooltip saat sidebar minimize memakai "GA Portal" (data-sb-tip, dibaca sidebar-enhance) --}}
                        <a href="{{ route('dashboard') }}" data-sb-tip="GA Portal"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="fas fa-home w-5 mr-3 text-gray-400"></i>
                            <span>GA Portal</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('hsrm.dashboard') }}" title="Dashboard"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('hsrm.dashboard') ? 'active' : '' }}">
                            <i class="fas fa-gauge-high w-5 mr-3 text-gray-400"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ $revCert > 0 ? route('hsrm.certificates.index', ['status_verif' => 'revision']) : route('hsrm.certificates.index') }}" title="Certificates & Licence"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('hsrm.certificates.*') ? 'active' : '' }}">
                            <i class="fas fa-certificate w-5 mr-3 text-gray-400"></i>
                            <span>Certificates & Licence</span>
                            @if($revCert > 0 || $pendCert > 0)
                            <span class="ml-auto flex items-center gap-1">
                                @if($pendCert > 0)
                                    <span class="bg-gray-200 text-gray-600 text-xs rounded-full px-2 py-0.5" title="{{ $pendCert }} certificate(s) waiting for approval" aria-label="{{ $pendCert }} certificates pending">{{ $pendCert }}</span>
                                @endif
                                @if($revCert > 0)
                                    <span class="badge-count text-white text-xs rounded-full px-2 py-0.5" title="{{ $revCert }} certificate(s) need revision" aria-label="{{ $revCert }} certificates need revision">{{ $revCert }}</span>
                                @endif
                            </span>
                            @endif
                        </a>
                    </li>
                    <li>
                        <a href="{{ $revEq > 0 ? route('hsrm.equipments.index', ['status_verif' => 'revision']) : route('hsrm.equipments.index') }}" title="Equipments"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('hsrm.equipments.*') ? 'active' : '' }}">
                            <i class="fas fa-fire-extinguisher w-5 mr-3 text-gray-400"></i>
                            <span>Equipments</span>
                            @if($revEq > 0 || $pendEq > 0)
                            <span class="ml-auto flex items-center gap-1">
                                @if($pendEq > 0)
                                    <span class="bg-gray-200 text-gray-600 text-xs rounded-full px-2 py-0.5" title="{{ $pendEq }} equipment(s) waiting for approval" aria-label="{{ $pendEq }} equipments pending">{{ $pendEq }}</span>
                                @endif
                                @if($revEq > 0)
                                    <span class="badge-count text-white text-xs rounded-full px-2 py-0.5" title="{{ $revEq }} equipment(s) need revision" aria-label="{{ $revEq }} equipments need revision">{{ $revEq }}</span>
                                @endif
                            </span>
                            @endif
                        </a>
                    </li>

                    {{-- ============================================================ --}}
                    {{-- MENU APPROVALS – tampil jika admin ATAU punya hak approve di area --}}
                    {{-- ============================================================ --}}
                    @php
                        $user = auth()->user();
                        $approveRoles = $user->hsrmUserRoles->filter(fn ($r) => (bool) $r->can_approve);
                        $canApprove = $canViewAll || $approveRoles->isNotEmpty();

                        // Pending dipecah: data BARU (pending_action=create) dan PERUBAHAN (update).
                        // Hanya area yang bisa di-approve (jika bukan admin). Satu query per tabel.
                        $pendingNew = $pendingCount = 0;
                        if ($canApprove) {
                            $areaIds = $approveRoles->pluck('area_id')->all();
                            foreach ([\App\Models\HSRM\HsrmCertificate::class, \App\Models\HSRM\HsrmEquipment::class] as $model) {
                                $p = $model::where('status_verif', 'pending')
                                    ->when(!$canViewAll, fn ($q) => $q->whereIn('area_id', $areaIds))
                                    ->selectRaw("COUNT(*) AS total, COALESCE(SUM(pending_action = 'create'), 0) AS baru")->first();
                                $pendingCount += (int) $p->total;
                                $pendingNew   += (int) $p->baru;
                            }
                        }
                        $pendingUpdate = $pendingCount - $pendingNew;
                    @endphp

                    @if($canApprove)
                    <li>
                        <a href="{{ route('hsrm.approvals.index') }}" title="Approvals"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 relative {{ request()->routeIs('hsrm.approvals.*') ? 'active' : '' }}">
                            <i class="fas fa-check-double w-5 mr-3 text-gray-400"></i>
                            <span>Approvals</span>
                            @if($pendingCount > 0)
                            <span class="ml-auto flex items-center gap-1">
                                @if($pendingNew > 0)
                                    <span class="bg-green-600 text-white text-xs rounded-full px-2 py-0.5" title="{{ $pendingNew }} new item(s) waiting for approval" aria-label="{{ $pendingNew }} new items pending">{{ $pendingNew }} new</span>
                                @endif
                                @if($pendingUpdate > 0)
                                    <span class="badge-count text-white text-xs rounded-full px-2 py-0.5" title="{{ $pendingUpdate }} update(s) waiting for approval" aria-label="{{ $pendingUpdate }} updates pending">{{ $pendingUpdate }}</span>
                                @endif
                            </span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- ============================================================ --}}
                    {{-- MENU MY QUOTA – khusus PIC, sekarang jadi dropdown (Quota Area, --}}
                    {{-- Certificate Types, Equipment Types), sama modelnya dengan       --}}
                    {{-- dropdown "Management" milik Admin.                             --}}
                    {{-- ============================================================ --}}
                    @if(!$isAdmin && session('hsrm_role') === 'pic')
                    <li class="nav-group" :class="{ open: openGroup === 'quota' }">
                        <div @click="toggleGroup('quota')" title="My Quota"
                             class="dropdown-toggle flex items-center justify-between p-3 rounded-lg text-gray-700">
                            <div class="flex items-center">
                                <i class="fas fa-circle-info w-5 mr-3 text-gray-400"></i>
                                <span class="font-medium">Informasi</span>
                            </div>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </div>
                        <div class="dropdown-content" :class="openGroup === 'quota' ? 'open' : 'closed'">
                            <ul class="dropdown-child space-y-1 pb-2">
                                <li>
                                    <a href="{{ route('hsrm.admin.quotas.index') }}"
                                       class="sidebar-link flex items-center rounded-lg {{ request()->routeIs('hsrm.admin.quotas.*') ? 'active' : '' }}">
                                        <i class="fas fa-chart-pie w-4 mr-3"></i>
                                        <span>Quota Area</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('hsrm.certificate-types.index') }}"
                                       class="sidebar-link flex items-center rounded-lg {{ request()->routeIs('hsrm.certificate-types.*') ? 'active' : '' }}">
                                        <i class="fas fa-tags w-4 mr-3"></i>
                                        <span>Certificate Types</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('hsrm.equipment-types.index') }}"
                                       class="sidebar-link flex items-center rounded-lg {{ request()->routeIs('hsrm.equipment-types.*') ? 'active' : '' }}">
                                        <i class="fas fa-toolbox w-4 mr-3"></i>
                                        <span>Equipment Types</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    @endif
                </ul>

                {{-- ============================================================ --}}
                {{-- MENU MANAGEMENT – admin, superadmin, management (management view-only) --}}
                {{-- ============================================================ --}}
                @if($canViewAll)
                <p class="mt-5 mb-1 px-3 text-[11px] font-semibold text-gray-400 uppercase nav-label">Admin</p>
                <ul class="space-y-1">
                    <li class="nav-group" :class="{ open: openGroup === 'management' }">
                        <div @click="toggleGroup('management')" title="Management"
                             class="dropdown-toggle flex items-center justify-between p-3 rounded-lg text-gray-700">
                            <div class="flex items-center">
                                <i class="fas fa-cogs w-5 mr-3 text-gray-400"></i>
                                <span class="font-medium">Management</span>
                            </div>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </div>
                        <div class="dropdown-content" :class="openGroup === 'management' ? 'open' : 'closed'">
                            <ul class="dropdown-child space-y-1 pb-2">
                                <li>
                                    <a href="{{ route('hsrm.admin.quotas.index') }}"
                                       class="sidebar-link flex items-center rounded-lg {{ request()->routeIs('hsrm.admin.quotas.*') ? 'active' : '' }}">
                                        <i class="fas fa-chart-pie w-4 mr-3"></i>
                                        <span>Budget & Quota</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('hsrm.certificate-types.index') }}"
                                       class="sidebar-link flex items-center rounded-lg {{ request()->routeIs('hsrm.certificate-types.*') ? 'active' : '' }}">
                                        <i class="fas fa-tags w-4 mr-3"></i>
                                        <span>Certificate Types</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('hsrm.equipment-types.index') }}"
                                       class="sidebar-link flex items-center rounded-lg {{ request()->routeIs('hsrm.equipment-types.*') ? 'active' : '' }}">
                                        <i class="fas fa-toolbox w-4 mr-3"></i>
                                        <span>Equipment Types</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('hsrm.logs.index') }}"
                                       class="sidebar-link flex items-center rounded-lg {{ request()->routeIs('hsrm.logs.*') ? 'active' : '' }}">
                                        <i class="fas fa-history w-4 mr-3"></i>
                                        <span>Logs</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    {{-- Duplicate Data – hanya user yang diceklis hsrm_data_ganda di Setting Access --}}
                    @if(\App\Helpers\HsrmRole::canManageDuplicates())
                    <li>
                        <a href="{{ route('hsrm.duplicates.index') }}" title="Duplicate Data"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('hsrm.duplicates.*') ? 'active' : '' }}">
                            <i class="fas fa-clone w-5 mr-3 text-gray-400"></i>
                            <span>Duplicate Data</span>
                        </a>
                    </li>
                    @endif

                    {{-- Role Access – khusus superadmin --}}
                    @if(\App\Helpers\HsrmRole::isSuperadmin())
                    <li>
                        <a href="{{ route('hsrm.superadmin.access.index') }}" title="Role Access"
                           class="sidebar-link flex items-center p-3 rounded-lg text-gray-700 {{ request()->routeIs('hsrm.superadmin.*') ? 'active' : '' }}">
                            <i class="fas fa-user-shield w-5 mr-3 text-gray-400"></i>
                            <span>Role Access</span>
                        </a>
                    </li>
                    @endif
                </ul>
                @endif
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
                            {{ strtoupper(substr(auth()->user()->username ?? auth()->user()->name ?? 'AD', 0, 2)) }}
                        </span>
                    </div>
                    <div class="min-w-0 text-left flex-1">
                        <h3 class="font-medium text-gray-800 truncate">{{ auth()->user()->name ?? 'User' }}</h3>
                        <p class="text-xs text-gray-500 truncate">
                            @if(session('hsrm_role') === 'superadmin')
                                Superadmin HSRM
                            @elseif(session('hsrm_role') === 'admin')
                                Admin HSRM
                            @elseif(session('hsrm_role') === 'management')
                                Management
                            @elseif(session('hsrm_role') === 'pic')
                                PIC
                            @else
                                User
                            @endif
                        </p>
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

                @if(session('success'))
                    <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded-lg">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded-lg">
                        {{ session('error') }}
                    </div>
                @endif
                @if(session('warning'))
                    <div class="bg-yellow-50 border-l-4 border-yellow-500 text-yellow-800 p-4 mb-4 rounded-lg">
                        {{ session('warning') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded-lg">
                        {{ $errors->first() }}
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Modal File Viewer (tanpa Bootstrap) -->
    <div id="fileModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/50 p-4"
         onclick="if (event.target === this) closeFileModal()">
        <div class="bg-white rounded-xl soft-shadow w-full max-w-4xl max-h-[90vh] overflow-auto">
            <div class="flex items-center justify-between px-5 py-3 soft-border-bottom border-b">
                <h5 class="font-semibold text-gray-800">View File</h5>
                <button type="button" onclick="closeFileModal()" aria-label="Close"
                        class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
            </div>
            <div id="fileViewer" class="flex items-center justify-center" style="min-height:400px;">
                <p class="text-gray-500">Loading...</p>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        document.addEventListener('alpine:init', () => {
            window.sidebarComponent = function(initialGroup) {
                return {
                    // Accordion: hanya satu group yang bisa terbuka ('management' | 'quota' | null)
                    openGroup: initialGroup,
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

        function closeFileModal() {
            const modal = document.getElementById('fileModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('fileViewer').innerHTML = '';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeFileModal();
        });

        function viewFile(url, fileType = null) {
            const viewer = document.getElementById('fileViewer');
            let ext = fileType;
            if (!ext) {
                ext = url.split('?')[0].split('.').pop().toLowerCase();
            }
            if (['jpg','jpeg','png','gif','webp'].includes(ext)) {
                viewer.innerHTML = `<img src="${url}" style="max-height:80vh; max-width:100%; width:auto;">`;
            } else if (ext === 'pdf') {
                viewer.innerHTML = `<iframe src="${url}" width="100%" height="600px" style="border:none;"></iframe>`;
            } else {
                viewer.innerHTML = `<a href="${url}" target="_blank" class="inline-block px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition">Download File</a>`;
            }
            const modal = document.getElementById('fileModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    </script>

    @stack('scripts')
</body>
</html>