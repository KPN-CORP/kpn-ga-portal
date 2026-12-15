@extends('layouts.app_car_drive_sidebar')
@section('title', 'Detail Request #' . $driverRequest->request_no)

@section('content')
@php
    $statusMap = [
        'pending_l1'     => ['Menunggu Atasan',   'bg-amber-100 text-amber-800',   'fa-hourglass-half'],
        'approved_l1'    => ['Disetujui Atasan',  'bg-sky-100 text-sky-800',       'fa-thumbs-up'],
        'rejected_l1'    => ['Ditolak Atasan',    'bg-rose-100 text-rose-800',     'fa-circle-xmark'],
        'approved_admin' => ['Disetujui Admin',   'bg-emerald-100 text-emerald-800','fa-circle-check'],
        'rejected_admin' => ['Ditolak Admin',     'bg-rose-100 text-rose-800',     'fa-circle-xmark'],
        'completed'      => ['Selesai',           'bg-blue-100 text-blue-800',     'fa-flag-checkered'],
    ];
    [$statusText, $statusClass, $statusIcon] = $statusMap[$driverRequest->status] ?? [ucfirst($driverRequest->status), 'bg-slate-100 text-slate-700', 'fa-circle-info'];
    $usage = \Carbon\Carbon::parse($driverRequest->usage_date);
@endphp

<div class="mx-auto max-w-3xl px-1 sm:px-4 py-2">

    <a href="{{ route('drms.driver.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-600 hover:text-blue-800 mb-3">
        <i class="fas fa-arrow-left text-xs"></i> Kembali ke Dashboard
    </a>

    {{-- HEADER --}}
    <div class="drv-page-head mb-5">
        <div class="relative z-10">
            <p class="text-blue-100 text-xs uppercase tracking-wider">Detail Permintaan</p>
            <div class="flex flex-wrap items-center justify-between gap-3 mt-1">
                <h1 class="text-2xl sm:text-3xl font-bold">#{{ $driverRequest->request_no }}</h1>
                <span class="drv-chip {{ $statusClass }} !text-sm !px-3 !py-1"><i class="fas {{ $statusIcon }}"></i> {{ $statusText }}</span>
            </div>
            <p class="text-blue-100 text-sm mt-2">
                <i class="far fa-calendar mr-1"></i>{{ $usage->translatedFormat('l, d F Y') }}
                &middot; <i class="far fa-clock mr-1"></i>{{ substr($driverRequest->start_time, 0, 5) }}
                &middot; {{ $driverRequest->trip_type == 'round_trip' ? 'Pulang Pergi' : 'Sekali Jalan' }}
            </p>
        </div>
    </div>

    {{-- RUTE --}}
    <div class="drv-card p-5 mb-4">
        <h2 class="text-sm font-bold text-gray-800 mb-4"><i class="fas fa-route text-blue-500 mr-2"></i>Rute Perjalanan</h2>
        <div class="flex gap-4">
            <div class="flex flex-col items-center pt-1">
                <span class="w-3.5 h-3.5 rounded-full border-2 border-blue-500 bg-white"></span>
                <span class="flex-1 border-l-2 border-dashed border-slate-300 my-1"></span>
                <span class="w-3.5 h-3.5 rounded-full bg-rose-500"></span>
            </div>
            <div class="flex-1 min-w-0 space-y-4 text-sm">
                <div>
                    <p class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">Lokasi Penjemputan</p>
                    <p class="text-gray-800 break-words">{{ $driverRequest->pickup_location }}</p>
                    @if($driverRequest->pickup_maps_link)
                        <a href="{{ $driverRequest->pickup_maps_link }}" target="_blank" class="drv-btn bg-blue-50 text-blue-700 hover:bg-blue-100 !py-1.5 !text-xs mt-2">
                            <i class="fas fa-location-dot"></i> Buka Google Maps
                        </a>
                    @endif
                </div>
                <div>
                    <p class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">Tujuan</p>
                    <p class="text-gray-800 break-words">{{ $driverRequest->destination }}</p>
                    @if($driverRequest->destination_maps_link)
                        <a href="{{ $driverRequest->destination_maps_link }}" target="_blank" class="drv-btn bg-rose-50 text-rose-700 hover:bg-rose-100 !py-1.5 !text-xs mt-2">
                            <i class="fas fa-flag-checkered"></i> Buka Google Maps
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- INFO --}}
    <div class="drv-card p-5 mb-4">
        <h2 class="text-sm font-bold text-gray-800 mb-4"><i class="fas fa-circle-info text-blue-500 mr-2"></i>Informasi Perjalanan</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            @php
                $tiles = [
                    ['fa-user',          'Pemohon',               $driverRequest->requester->name ?? '-'],
                    ['fa-calendar-day',  'Tanggal Penggunaan',    $usage->format('d M Y')],
                    ['fa-clock',         'Jam Berangkat',         $driverRequest->start_time],
                    ['fa-hourglass-end', 'Perkiraan Jam Selesai', $driverRequest->end_time ?? '-'],
                ];
                if ($driverRequest->trip_type == 'round_trip' && $driverRequest->return_date) {
                    $tiles[] = ['fa-rotate-left', 'Tanggal Kembali',      \Carbon\Carbon::parse($driverRequest->return_date)->format('d M Y')];
                    $tiles[] = ['fa-clock',       'Perkiraan Jam Kembali', $driverRequest->return_time ?? $driverRequest->end_time];
                }
                if ($driverRequest->vehicle) {
                    $tiles[] = ['fa-car-side', 'Kendaraan', $driverRequest->vehicle->type . ' - ' . $driverRequest->vehicle->plate_number];
                }
                if ($driverRequest->voucher) {
                    $tiles[] = ['fa-ticket', 'Voucher', $driverRequest->voucher->code . ' (' . ucfirst($driverRequest->voucher->type) . ') - Rp ' . number_format($driverRequest->voucher->nominal, 0, ',', '.')];
                }
            @endphp
            @foreach($tiles as $tile)
                <div class="flex items-start gap-3 bg-slate-50 rounded-xl px-3 py-2.5">
                    <span class="drv-ico bg-white text-blue-500 shadow-sm"><i class="fas {{ $tile[0] }} text-sm"></i></span>
                    <div class="min-w-0">
                        <dt class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">{{ $tile[1] }}</dt>
                        <dd class="text-gray-800 break-words">{{ $tile[2] }}</dd>
                    </div>
                </div>
            @endforeach
            <div class="sm:col-span-2 flex items-start gap-3 bg-slate-50 rounded-xl px-3 py-2.5">
                <span class="drv-ico bg-white text-blue-500 shadow-sm"><i class="fas fa-file-lines text-sm"></i></span>
                <div class="min-w-0">
                    <dt class="text-[11px] uppercase tracking-wide text-gray-400 font-semibold">Keperluan</dt>
                    <dd class="text-gray-800 break-words">{{ $driverRequest->purpose ?? '-' }}</dd>
                </div>
            </div>
        </dl>

        @if($driverRequest->rejection_reason)
            <div class="mt-4 flex items-start gap-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl px-3 py-2.5 text-sm">
                <i class="fas fa-circle-exclamation mt-0.5"></i>
                <div><p class="font-semibold">Catatan</p><p>{{ $driverRequest->rejection_reason }}</p></div>
            </div>
        @endif
    </div>

    {{-- AKSI --}}
    @if($driverRequest->status === 'approved_admin')
        <div class="flex flex-wrap gap-2">
            <a href="{{ route(config('ocr.driver_default', true) ? 'drms.ocr_trip_log.create' : 'drms.driver.trip.log.create', $driverRequest->id) }}" class="drv-btn bg-blue-600 text-white hover:bg-blue-700">
                <i class="fas fa-pen-to-square"></i> Isi / Perbaiki Log Perjalanan
            </a>
            <a href="{{ route('drms.driver.dashboard') }}" class="drv-btn bg-slate-200 text-slate-700 hover:bg-slate-300">Kembali</a>
        </div>
    @endif
</div>
@endsection
