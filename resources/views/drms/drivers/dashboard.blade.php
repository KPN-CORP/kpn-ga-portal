@extends('layouts.app_car_drive_sidebar')
@section('title', 'Dashboard Driver')

@section('content')
@php
    $driverName = auth()->user()->driver->name ?? 'Driver';
    $hour = now()->hour;
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

    $revisionLogs = $upcomingRequests->filter(fn($r) => $r->tripLog && $r->tripLog->needsRevision());
    $todayCount   = $upcomingRequests->filter(fn($r) => \Carbon\Carbon::parse($r->usage_date)->isToday())->count();
    $activeCount  = $upcomingRequests->count();
    $historyTotal = $historyRequests->total();

    // Warna per kondisi kartu (class ditulis utuh supaya terbaca Tailwind)
    $tones = [
        'amber'   => ['bar' => 'bg-amber-400',   'date' => 'bg-amber-50 text-amber-700',     'chip' => 'bg-amber-100 text-amber-800'],
        'blue'    => ['bar' => 'bg-blue-500',    'date' => 'bg-blue-50 text-blue-700',       'chip' => 'bg-blue-100 text-blue-800'],
        'emerald' => ['bar' => 'bg-emerald-500', 'date' => 'bg-emerald-50 text-emerald-700', 'chip' => 'bg-emerald-100 text-emerald-800'],
        'slate'   => ['bar' => 'bg-slate-300',   'date' => 'bg-slate-100 text-slate-600',    'chip' => 'bg-slate-100 text-slate-700'],
        'rose'    => ['bar' => 'bg-rose-400',    'date' => 'bg-rose-50 text-rose-700',       'chip' => 'bg-rose-100 text-rose-800'],
    ];
@endphp

<div class="mx-auto max-w-5xl px-1 sm:px-4 py-2"
     x-data="{ tab: (location.hash === '#history' || {{ request()->has('page') ? 'true' : 'false' }}) ? 'history' : 'aktif' }"
     @hashchange.window="tab = location.hash === '#history' ? 'history' : 'aktif'">

    {{-- Notifikasi --}}
    @if(session('success'))
        <div class="flex items-start gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl mb-4">
            <i class="fas fa-circle-check mt-0.5"></i><span>{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl mb-4">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- HERO --}}
    <div class="drv-page-head mb-5">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-blue-100 text-sm">{{ $greet }} 👋</p>
                <h1 class="text-2xl sm:text-3xl font-bold leading-tight truncate">{{ $driverName }}</h1>
                <p class="text-blue-100 text-sm mt-1">
                    <i class="far fa-calendar mr-1"></i>{{ now()->translatedFormat('l, d F Y') }}
                    &middot;
                    @if($todayCount > 0)
                        Ada <span class="font-semibold text-white">{{ $todayCount }} perjalanan</span> hari ini
                    @else
                        Tidak ada perjalanan hari ini
                    @endif
                </p>
            </div>
            <a href="{{ route('drms.driver.reimbursements.index') }}"
               class="drv-btn bg-white text-blue-700 hover:bg-blue-50">
                <i class="fas fa-file-invoice-dollar"></i> Reimburse
            </a>
        </div>
    </div>

    {{-- STAT --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
        <div class="drv-card p-4 flex items-center gap-3">
            <span class="drv-ico bg-blue-50 text-blue-600"><i class="fas fa-route"></i></span>
            <div><p class="text-2xl font-bold leading-none">{{ $activeCount }}</p><p class="text-xs text-gray-500 mt-1">Jadwal aktif</p></div>
        </div>
        <div class="drv-card p-4 flex items-center gap-3">
            <span class="drv-ico bg-emerald-50 text-emerald-600"><i class="fas fa-sun"></i></span>
            <div><p class="text-2xl font-bold leading-none">{{ $todayCount }}</p><p class="text-xs text-gray-500 mt-1">Hari ini</p></div>
        </div>
        <div class="drv-card p-4 flex items-center gap-3 {{ $revisionLogs->count() ? 'ring-2 ring-amber-300' : '' }}">
            <span class="drv-ico bg-amber-50 text-amber-600"><i class="fas fa-pen-to-square"></i></span>
            <div><p class="text-2xl font-bold leading-none">{{ $revisionLogs->count() }}</p><p class="text-xs text-gray-500 mt-1">Perlu revisi</p></div>
        </div>
        <div class="drv-card p-4 flex items-center gap-3">
            <span class="drv-ico bg-indigo-50 text-indigo-600"><i class="fas fa-clock-rotate-left"></i></span>
            <div><p class="text-2xl font-bold leading-none">{{ $historyTotal }}</p><p class="text-xs text-gray-500 mt-1">Riwayat trip</p></div>
        </div>
    </div>

    {{-- AKSES CEPAT --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        @foreach([
            ['route' => route(config('ocr.driver_default', true) ? 'drms.ocr_fuel_logs.create' : 'drms.fuel-logs.create'),         'icon' => 'fa-gas-pump',          'label' => 'Isi BBM/Charger',     'sub' => 'Tanpa perlu perjalanan', 'grad' => 'bg-amber-50 text-amber-600'],
            ['route' => route('drms.driver.expenses.create'),   'icon' => 'fa-receipt',           'label' => 'Catat Pengeluaran',   'sub' => 'Tol, parkir, dll',       'grad' => 'bg-blue-50 text-blue-600'],
            ['route' => route('drms.driver.reimbursements.create'), 'icon' => 'fa-file-invoice-dollar', 'label' => 'Ajukan Reimburse', 'sub' => 'Pengeluaran + BBM',     'grad' => 'bg-emerald-50 text-emerald-600'],
            ['route' => route('drms.driver.service.index'),     'icon' => 'fa-screwdriver-wrench','label' => 'Servis & Perbaikan',  'sub' => 'Ajukan ke admin',        'grad' => 'bg-rose-50 text-rose-600'],
        ] as $q)
            <a href="{{ $q['route'] }}" class="drv-card p-3 flex items-center gap-3 hover:-translate-y-0.5 hover:shadow-lg transition">
                <span class="w-11 h-11 rounded-xl {{ $q['grad'] }} flex items-center justify-center shrink-0">
                    <i class="fas {{ $q['icon'] }}"></i>
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-gray-800 truncate">{{ $q['label'] }}</span>
                    <span class="block text-[11px] text-gray-500 truncate">{{ $q['sub'] }}</span>
                </span>
            </a>
        @endforeach
    </div>

    {{-- ALERT REVISI --}}
    @if($revisionLogs->count() > 0)
        <div class="flex items-start gap-3 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl mb-5">
            <i class="fas fa-triangle-exclamation text-amber-500 mt-0.5"></i>
            <p class="text-sm">
                <span class="font-bold">{{ $revisionLogs->count() }}</span> log perjalanan perlu direvisi.
                Tekan tombol <span class="font-semibold">Perbaiki Log</span> pada kartu perjalanan di bawah.
            </p>
        </div>
    @endif

    {{-- TAB (bentuk sama dengan komponen x-tab-status) + FILTER --}}
    <div class="grid grid-cols-2 gap-2 md:flex md:gap-1 md:border-b md:border-gray-200 mb-3">
        <button type="button" @click="tab='aktif'; history.replaceState(null,'',location.pathname+location.search)"
                class="flex flex-col items-center justify-center gap-1 rounded-lg border px-2 py-2 text-xs font-semibold text-center transition md:flex-row md:gap-0 md:rounded-none md:border-0 md:border-b-2 md:px-4 md:py-2.5 md:text-sm md:-mb-px"
                :class="tab==='aktif' ? 'bg-blue-600 border-blue-600 text-white md:bg-transparent md:text-blue-600' : 'bg-white border-gray-200 text-gray-600 md:bg-transparent md:border-transparent md:text-gray-500 md:hover:text-gray-700'">
            <span><i class="fas fa-calendar-check mr-1"></i> Jadwal Aktif</span>
            <span class="md:ml-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $activeCount > 0 ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-400' }}">{{ $activeCount }}</span>
        </button>
        <button type="button" @click="tab='history'; history.replaceState(null,'','#history')"
                class="flex flex-col items-center justify-center gap-1 rounded-lg border px-2 py-2 text-xs font-semibold text-center transition md:flex-row md:gap-0 md:rounded-none md:border-0 md:border-b-2 md:px-4 md:py-2.5 md:text-sm md:-mb-px"
                :class="tab==='history' ? 'bg-blue-600 border-blue-600 text-white md:bg-transparent md:text-blue-600' : 'bg-white border-gray-200 text-gray-600 md:bg-transparent md:border-transparent md:text-gray-500 md:hover:text-gray-700'">
            <span><i class="fas fa-clock-rotate-left mr-1"></i> History</span>
            <span class="md:ml-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $historyTotal > 0 ? 'bg-gray-200 text-gray-700' : 'bg-gray-100 text-gray-400' }}">{{ $historyTotal }}</span>
        </button>
    </div>
    <div class="flex justify-end mb-4" x-show="tab==='aktif'">
        <form method="GET" action="{{ route('drms.driver.dashboard') }}" class="flex items-center gap-2">
            <label class="text-xs font-medium text-gray-500 hidden sm:block">Mulai tanggal</label>
            <input type="date" name="date" value="{{ $date ?? '' }}" class="border border-slate-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
            <button type="submit" class="drv-btn px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white"><i class="fas fa-filter"></i> Filter</button>
            @if(request('date'))
                <a href="{{ route('drms.driver.dashboard') }}" class="drv-btn text-slate-700 px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
            @endif
        </form>
    </div>

    {{-- ================= JADWAL AKTIF ================= --}}
    <div x-show="tab==='aktif'" x-cloak>
        @forelse($upcomingRequests as $req)
            @php
                $log = $req->tripLog;
                $needsRevision = $log && $log->needsRevision();
                $isSubmitted = $log && $log->is_submitted;
                $logRejected = $log && $log->isRejected();
                $u = \Carbon\Carbon::parse($req->usage_date);

                if ($needsRevision)                             { $t = 'amber';   $sLabel = 'Perlu Revisi';          $sIcon = 'fa-triangle-exclamation'; }
                elseif ($logRejected)                           { $t = 'rose';    $sLabel = 'Log Ditolak';           $sIcon = 'fa-circle-xmark'; }
                elseif ($isSubmitted && !$log->is_verified)     { $t = 'blue';    $sLabel = 'Menunggu Verifikasi';   $sIcon = 'fa-hourglass-half'; }
                elseif ($log && $log->is_verified)              { $t = 'emerald'; $sLabel = 'Terverifikasi';         $sIcon = 'fa-circle-check'; }
                else                                            { $t = 'slate';   $sLabel = 'Terjadwal';             $sIcon = 'fa-calendar-day'; }
            @endphp

            <article class="drv-card mb-4 overflow-hidden flex">
                <div class="w-1.5 shrink-0 {{ $tones[$t]['bar'] }}"></div>
                <div class="flex-1 min-w-0 p-4">

                    {{-- Header kartu --}}
                    <div class="flex items-start gap-3">
                        <div class="w-14 shrink-0 rounded-xl text-center py-1.5 {{ $tones[$t]['date'] }}">
                            <p class="text-xl font-bold leading-none">{{ $u->format('d') }}</p>
                            <p class="text-[11px] uppercase font-semibold mt-0.5">{{ $u->translatedFormat('M') }}</p>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-bold text-gray-800">#{{ $req->request_no }}</span>
                                @if($u->isToday())
                                    <span class="drv-chip bg-emerald-100 text-emerald-700"><i class="fas fa-circle text-[6px] drv-pulse"></i> Hari ini</span>
                                @elseif($u->isTomorrow())
                                    <span class="drv-chip bg-sky-100 text-sky-700">Besok</span>
                                @endif
                                <span class="drv-chip bg-slate-100 text-slate-600">
                                    <i class="fas {{ $req->trip_type == 'round_trip' ? 'fa-arrows-rotate' : 'fa-arrow-right' }}"></i>
                                    {{ $req->trip_type == 'round_trip' ? 'Pulang Pergi' : 'Sekali Jalan' }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-500 mt-1">
                                <i class="far fa-clock mr-1"></i>{{ substr($req->start_time, 0, 5) }}
                                @if($req->vehicle)
                                    &middot; <i class="fas fa-car-side mr-1"></i>{{ $req->vehicle->type }} <span class="font-semibold text-gray-700">({{ $req->vehicle->plate_number }})</span>
                                @endif
                            </p>
                        </div>
                        <span class="drv-chip {{ $tones[$t]['chip'] }} hidden sm:inline-flex"><i class="fas {{ $sIcon }}"></i> {{ $sLabel }}</span>
                    </div>
                    <span class="drv-chip {{ $tones[$t]['chip'] }} sm:hidden mt-2"><i class="fas {{ $sIcon }}"></i> {{ $sLabel }}</span>

                    {{-- Rute --}}
                    <div class="mt-4 flex gap-3">
                        <div class="flex flex-col items-center pt-1">
                            <span class="w-3 h-3 rounded-full border-2 border-blue-500 bg-white"></span>
                            <span class="flex-1 w-px border-l-2 border-dashed border-slate-300 my-1"></span>
                            <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                        </div>
                        <div class="flex-1 min-w-0 space-y-3 text-sm">
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">Penjemputan</p>
                                <p class="text-gray-800 break-words">{{ $req->pickup_location }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">Tujuan</p>
                                <p class="text-gray-800 break-words">{{ $req->destination }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-gray-600">
                        <div class="bg-slate-50 rounded-lg px-3 py-2"><i class="far fa-user mr-1 text-gray-400"></i><span class="font-medium">Pemohon:</span> {{ $req->requester->name ?? '-' }}</div>
                        <div class="bg-slate-50 rounded-lg px-3 py-2"><i class="far fa-file-lines mr-1 text-gray-400"></i><span class="font-medium">Keperluan:</span> {{ \Illuminate\Support\Str::limit($req->purpose, 60) }}</div>
                    </div>

                    @if($req->passengers && $req->passengers->count())
                        <div class="mt-3 bg-purple-50 border border-purple-200 rounded-lg px-3 py-2 text-xs text-purple-800">
                            <i class="fas fa-link mr-1"></i><span class="font-semibold">Trip gabungan</span> — menumpang:
                            {{ $req->passengers->pluck('requester.name')->filter()->join(', ') }}
                        </div>
                    @endif

                    {{-- Maps --}}
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if($req->pickup_maps_link)
                            <a href="{{ $req->pickup_maps_link }}" target="_blank" class="drv-btn bg-blue-50 text-blue-700 hover:bg-blue-100 !py-1.5 !text-xs">
                                <i class="fas fa-location-dot"></i> Maps Penjemputan
                            </a>
                        @endif
                        @if($req->destination_maps_link)
                            <a href="{{ $req->destination_maps_link }}" target="_blank" class="drv-btn bg-rose-50 text-rose-700 hover:bg-rose-100 !py-1.5 !text-xs">
                                <i class="fas fa-flag-checkered"></i> Maps Tujuan
                            </a>
                        @endif
                        @if(!$req->pickup_maps_link && !$req->destination_maps_link)
                            <span class="text-gray-400 text-xs italic">Tidak ada link Maps</span>
                        @endif
                    </div>

                    {{-- Alasan admin jika log ditolak --}}
                    @if($logRejected && $log->verification_notes)
                        <div class="mt-3 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 text-sm">
                            <i class="fas fa-circle-xmark text-rose-500 mr-1"></i>
                            <span class="font-semibold text-rose-800">Log ditolak admin:</span>
                            <span class="text-rose-700">{{ $log->verification_notes }}</span>
                        </div>
                    @endif

                    {{-- Catatan admin jika revisi --}}
                    @if($needsRevision && $log && $log->revision_note)
                        <div class="mt-3 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-sm">
                            <i class="fas fa-thumbtack text-amber-500 mr-1"></i>
                            <span class="font-semibold text-amber-800">Catatan Admin:</span>
                            <span class="text-amber-700">{{ $log->revision_note }}</span>
                        </div>
                    @endif

                    @if($req->canReleaseToday() || $req->releaseToday())
                        <div class="mt-3">@include('drms.partials.release_box', ['req' => $req])</div>
                    @endif

                    {{-- Aksi --}}
                    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('drms.driver.requests.show', $req->id) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">
                            Detail lengkap <i class="fas fa-arrow-right text-xs ml-1"></i>
                        </a>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($req->logExpired)
                                <span class="text-xs text-rose-500 italic">
                                    <i class="fas fa-clock mr-1"></i>Batas isi log ({{ \App\Models\Drms\DriverRequest::LOG_FILL_DAYS }} hari) sudah lewat
                                </span>
                            @elseif(!$req->logVerified && !$logRejected)
                                <a href="{{ route(config('ocr.driver_default', true) ? 'drms.ocr_trip_log.create' : 'drms.driver.trip.log.create', $req->id) }}"
                                   class="drv-btn {{ $needsRevision ? 'bg-amber-500 hover:bg-amber-600' : 'bg-blue-600 hover:bg-blue-700' }} text-white">
                                    <i class="fas fa-pen-to-square"></i> {{ $needsRevision ? 'Perbaiki Log' : 'Isi Log' }}
                                </a>
                            @endif
                            @if($req->status === 'approved_admin' && !$needsRevision && !$req->logExpired)
                                @if($req->logSubmitted && $req->dateArrived)
                                    <form action="{{ route('drms.driver.requests.complete', $req->id) }}" method="POST" onsubmit="return confirm('Tandai perjalanan ini selesai?')">
                                        @csrf
                                        <button type="submit" class="drv-btn bg-emerald-600 text-white hover:bg-emerald-700">
                                            <i class="fas fa-circle-check"></i> Selesaikan
                                        </button>
                                    </form>
                                @elseif(!$req->logSubmitted)
                                    <span class="text-xs text-gray-400 italic" title="Isi &amp; submit Log Perjalanan terlebih dahulu">
                                        <i class="fas fa-lock mr-1"></i>Isi Log dulu untuk bisa menyelesaikan
                                    </span>
                                @elseif(!$req->dateArrived)
                                    <span class="text-xs text-gray-400 italic">
                                        <i class="fas fa-lock mr-1"></i>Belum bisa diselesaikan sebelum {{ $u->format('d M Y') }}
                                    </span>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="drv-card px-6 py-12 text-center">
                <span class="w-16 h-16 mx-auto rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-2xl"><i class="fas fa-mug-hot"></i></span>
                <p class="mt-4 font-semibold text-gray-700">Belum ada jadwal aktif</p>
                <p class="text-sm text-gray-500">Santai dulu, jadwal baru akan muncul di sini setelah disetujui admin.</p>
            </div>
        @endforelse
    </div>

    {{-- ================= HISTORY ================= --}}
    <div x-show="tab==='history'" x-cloak>
        @forelse($historyRequests as $req)
            @php
                $log = $req->tripLog;
                $needsRevision = $log && $log->needsRevision();
                $logRejected = $log && $log->isRejected();
                $u = \Carbon\Carbon::parse($req->usage_date);
                $isDone = $req->status == 'completed';
                // Selesai (ditutup otomatis / manual) tapi log tidak pernah dikirim driver.
                $logEmpty = $isDone && !$needsRevision && !($log && $log->is_submitted);
                $t = $needsRevision ? 'amber' : ($logEmpty ? 'slate' : ($isDone ? 'blue' : 'rose'));
            @endphp
            <article class="drv-card mb-3 overflow-hidden flex">
                <div class="w-1.5 shrink-0 {{ $tones[$t]['bar'] }}"></div>
                <div class="flex-1 min-w-0 p-4">
                    <div class="flex items-start gap-3">
                        <div class="w-14 shrink-0 rounded-xl text-center py-1.5 {{ $tones[$t]['date'] }}">
                            <p class="text-xl font-bold leading-none">{{ $u->format('d') }}</p>
                            <p class="text-[11px] uppercase font-semibold mt-0.5">{{ $u->translatedFormat('M') }}</p>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-bold text-gray-800">#{{ $req->request_no }}</span>
                                <span class="drv-chip bg-slate-100 text-slate-600">
                                    <i class="fas {{ $req->trip_type == 'round_trip' ? 'fa-arrows-rotate' : 'fa-arrow-right' }}"></i>
                                    {{ $req->trip_type == 'round_trip' ? 'Pulang Pergi' : 'Sekali Jalan' }}
                                </span>
                                @if($needsRevision)
                                    <span class="drv-chip bg-amber-100 text-amber-800"><i class="fas fa-triangle-exclamation"></i> Perlu Revisi</span>
                                @else
                                    <span class="drv-chip {{ $isDone ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-800' }}">
                                        <i class="fas {{ $isDone ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                                        {{ $isDone ? 'Selesai' : 'Ditolak Admin' }}
                                    </span>
                                    @if($logEmpty)
                                        <span class="drv-chip bg-slate-200 text-slate-700"><i class="fas fa-file-circle-xmark"></i> Log tidak diisi</span>
                                    @endif
                                    @if($logRejected)
                                        <span class="drv-chip bg-rose-100 text-rose-800"><i class="fas fa-file-circle-xmark"></i> Log ditolak</span>
                                    @endif
                                    @if($isDone && $req->completed_at)
                                        <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($req->completed_at)->format('d M Y, H:i') }}</span>
                                    @endif
                                @endif
                            </div>
                            <p class="text-sm text-gray-700 mt-1.5 break-words">
                                <i class="fas fa-location-dot text-blue-400 mr-1"></i>{{ $req->pickup_location }}
                                <i class="fas fa-arrow-right text-gray-300 mx-1 text-xs"></i>
                                <i class="fas fa-flag-checkered text-rose-400 mr-1"></i>{{ $req->destination }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="far fa-user mr-1"></i>{{ $req->requester->name ?? '-' }}
                                &middot; {{ \Illuminate\Support\Str::limit($req->purpose, 60) }}
                            </p>
                        </div>
                    </div>

                    @if($req->passengers && $req->passengers->count())
                        <div class="mt-3 bg-purple-50 border border-purple-200 rounded-lg px-3 py-2 text-xs text-purple-800">
                            <i class="fas fa-link mr-1"></i><span class="font-semibold">Trip gabungan</span> — menumpang:
                            {{ $req->passengers->pluck('requester.name')->filter()->join(', ') }}
                        </div>
                    @endif

                    @if($needsRevision && $log && $log->revision_note)
                        <div class="mt-3 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-sm">
                            <i class="fas fa-thumbtack text-amber-500 mr-1"></i>
                            <span class="font-semibold text-amber-800">Catatan Admin:</span>
                            <span class="text-amber-700">{{ $log->revision_note }}</span>
                        </div>
                    @endif
                    @if($logRejected && $log->verification_notes)
                        <div class="mt-3 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 text-sm">
                            <i class="fas fa-circle-xmark text-rose-500 mr-1"></i>
                            <span class="font-semibold text-rose-800">Log ditolak admin:</span>
                            <span class="text-rose-700">{{ $log->verification_notes }}</span>
                        </div>
                    @endif

                    <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap gap-3 text-xs">
                            @if($req->pickup_maps_link)
                                <a href="{{ $req->pickup_maps_link }}" target="_blank" class="text-blue-600 hover:underline"><i class="fas fa-location-dot mr-1"></i>Maps Jemput</a>
                            @endif
                            @if($req->destination_maps_link)
                                <a href="{{ $req->destination_maps_link }}" target="_blank" class="text-rose-600 hover:underline"><i class="fas fa-flag-checkered mr-1"></i>Maps Tujuan</a>
                            @endif
                        </div>
                        <div class="flex items-center gap-3">
                            @if($needsRevision)
                                <a href="{{ route(config('ocr.driver_default', true) ? 'drms.ocr_trip_log.create' : 'drms.driver.trip.log.create', $req->id) }}" class="drv-btn bg-amber-500 text-white hover:bg-amber-600 !py-1.5 !text-xs">
                                    <i class="fas fa-pen-to-square"></i> Perbaiki Log
                                </a>
                            @endif
                            <a href="{{ route('drms.driver.requests.show', $req->id) }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">
                                Detail <i class="fas fa-arrow-right text-xs ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="drv-card px-6 py-12 text-center">
                <span class="w-16 h-16 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-2xl"><i class="fas fa-box-open"></i></span>
                <p class="mt-4 font-semibold text-gray-700">Belum ada history</p>
                <p class="text-sm text-gray-500">Perjalanan yang sudah selesai akan tersimpan di sini.</p>
            </div>
        @endforelse

        <div class="mt-4">{{ $historyRequests->withQueryString()->links() }}</div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cegah klik ganda pada form Selesaikan.
    document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function() {
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.dataset.originalText = btn.innerHTML;
                btn.disabled = true;
                btn.classList.add('opacity-60', 'cursor-not-allowed');
                btn.innerHTML = 'Memproses...';
            }
        });
    });
});
</script>
@endsection
