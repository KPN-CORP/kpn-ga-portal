@extends('layouts.app_car_sidebar')
@section('title', 'Monitoring Log Driver')

@section('content')
<div class="w-full">
    {{-- Header: jadi kartu judul otomatis (tema win11), ikon dari menu aktif --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold">Monitoring Log Driver</h1>
            <p class="text-gray-600 text-sm">Kelola dan verifikasi log perjalanan driver</p>
        </div>
        <a href="{{ route('drms.admin.operational.dashboard') }}"
           class="inline-flex items-center justify-center gap-2 w-full md:w-auto px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">
            <i class="fas fa-chart-pie text-gray-500" aria-hidden="true"></i> Dashboard Grafik
        </a>
    </div>

    {{-- Filter & Pencarian --}}
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" action="{{ route('drms.admin.monitoring.logs') }}" class="space-y-4">
            <div class="flex flex-wrap gap-3 items-end">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Cari Plat + Merek</label>
                    @include('drms.partials.vehicle-suggest', [
                        'vehicles'    => $vehicles,
                        'name'        => 'search',
                        'value'       => request('search'),
                        'placeholder' => 'Plat nomor / merek (cth: B 1929 BYD) atau no. request',
                        'uid'         => 'monitor_plate_brand',
                    ])
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Driver</label>
                    <select name="driver_id" class="border border-gray-300 focus:ring-2 focus:ring-blue-500 px-3 py-2 rounded-lg text-sm">
                        <option value="">Semua Driver</option>
                        @foreach($drivers as $d)
                            <option value="{{ $d->id }}" {{ request('driver_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="border border-gray-300 focus:ring-2 focus:ring-blue-500 px-3 py-2 rounded-lg text-sm">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>⏳ Menunggu Verifikasi</option>
                        <option value="verified" {{ request('status') == 'verified' ? 'selected' : '' }}>✅ Diverifikasi</option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>❌ Ditolak</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>📝 Draft</option>
                        @if($revisionCount > 0 || request('status') == 'revision')
                            <option value="revision" {{ request('status') == 'revision' ? 'selected' : '' }}>🔄 Perlu Revisi (alur lama)</option>
                        @endif
                    </select>
                </div>
                <x-drms.filter-periode :year="$year" :month="$month"
                    label-class="block text-xs font-medium text-gray-700 mb-1"
                    select-class="border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500" />
                <div class="flex gap-2 w-full sm:w-auto">
                    <button type="submit" class="flex-1 sm:flex-none px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition">Cari</button>
                    @if(request()->anyFilled(['search', 'driver_id', 'status']))
                        <a href="{{ route('drms.admin.monitoring.logs') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center transition">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Quick Stats --}}
    {{-- PENTING: total, pending, verified, draft, revision di bawah ini dihitung di
         controller dari QUERY PENUH (sesuai filter search/tanggal/bulan yang aktif),
         BUKAN dari $logs (yang cuma berisi 20 data di halaman yang sedang tampil). --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 uppercase">Total Log</p>
            <p class="text-2xl font-bold">{{ $totalLogs }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-gray-500 uppercase">Menunggu Verifikasi</p>
            <p class="text-2xl font-bold text-yellow-600">{{ $pendingCount }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 uppercase">Diverifikasi</p>
            <p class="text-2xl font-bold text-green-600">{{ $verifiedCount }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border-l-4 border-red-500">
            <p class="text-xs text-gray-500 uppercase">Ditolak</p>
            <p class="text-2xl font-bold text-red-600">{{ $rejectedCount }}</p>
            @if($revisionCount > 0)
                <p class="text-xs text-gray-500 mt-1">+ {{ $revisionCount }} perlu revisi (alur lama)</p>
            @endif
        </div>
    </div>

    {{-- Daftar Log dalam Kartu --}}
    <div class="space-y-4">
        @forelse($logs as $log)
            @php
                $statusText = 'Draft';
                $statusColor = 'bg-gray-100 text-gray-700';
                $badgeIcon = '📝';
                if ($log->is_verified) {
                    $statusText = 'Diverifikasi';
                    $statusColor = 'bg-green-100 text-green-700';
                    $badgeIcon = '✅';
                } elseif ($log->isRejected()) {
                    $statusText = 'Ditolak';
                    $statusColor = 'bg-red-100 text-red-700';
                    $badgeIcon = '❌';
                } elseif ($log->is_submitted && !$log->is_verified) {
                    $statusText = 'Menunggu Verifikasi';
                    $statusColor = 'bg-yellow-100 text-yellow-700';
                    $badgeIcon = '⏳';
                } elseif ($log->needsRevision()) {
                    $statusText = 'Perlu Revisi';
                    $statusColor = 'bg-red-100 text-red-700';
                    $badgeIcon = '🔄';
                }

                $isRevisionDeadlinePassed = $log->revision_requested_at && \Carbon\Carbon::now()->diffInDays($log->revision_requested_at) >= 7;
                $revisionDeadline = $log->revision_requested_at ? \Carbon\Carbon::parse($log->revision_requested_at)->addDays(7)->format('d M Y H:i') : null;
            @endphp
            <div class="bg-white rounded-lg shadow hover:shadow-md transition border {{ $log->needsRevision() ? 'border-red-300' : 'border-gray-200' }}">
                <div class="px-6 py-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex-1">
                        <div class="flex items-center gap-3 flex-wrap">
                            <span class="font-semibold text-lg">#{{ $log->request->request_no ?? '-' }}</span>
                            <span class="text-sm text-gray-500">👤 {{ $log->request->driver->name ?? '-' }}</span>
                            <span class="text-sm text-gray-600">🚗 {{ $log->request->vehicle->plate_number ?? '-' }} {{ $log->request->vehicle->type ?? '' }}</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $statusColor }}">{{ $badgeIcon }} {{ $statusText }}</span>
                            @include('drms.admin.partials.ocr_tanda', ['log' => $log])
                            @if($log->needsRevision() && $revisionDeadline)
                                <span class="text-xs text-gray-400">
                                    ⏱️ Batas revisi: {{ $revisionDeadline }}
                                    @if($isRevisionDeadlinePassed)
                                        <span class="text-red-600 font-bold">(LEWAT!)</span>
                                    @endif
                                </span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2 mt-2 text-sm">
                            <div><span class="text-gray-500">📟 Odometer:</span> {{ $log->odometer_start ?? '-' }} → {{ $log->odometer_finish ?? '-' }}</div>
                            <div><span class="text-gray-500">📏 Jarak:</span> {{ $log->distance ?? '-' }} km</div>
                            <div><span class="text-gray-500">📅 Dikirim:</span> {{ $log->submitted_at ? $log->submitted_at->format('d M Y H:i') : '-' }}</div>
                        </div>
                        @if($log->verification_notes)
                            <div class="mt-2 text-sm {{ $log->isRejected() ? 'bg-red-50 border-red-200' : 'bg-gray-50 border-gray-200' }} p-2 rounded border">
                                <span class="font-medium {{ $log->isRejected() ? 'text-red-600' : 'text-gray-600' }}">{{ $log->isRejected() ? '❌ Alasan ditolak:' : '📝 Catatan:' }}</span> {{ $log->verification_notes }}
                            </div>
                        @endif
                        @if($log->revision_note)
                            <div class="mt-2 text-sm bg-red-50 p-2 rounded border border-red-200">
                                <span class="font-medium text-red-600">🔄 Catatan Revisi:</span> {{ $log->revision_note }}
                            </div>
                        @endif
                    </div>
                    {{-- Aturan tombol aksi: aksi utama berwarna, Detail bergaris abu (px-3 py-1 text-xs) --}}
                    <div class="flex gap-2">
                        @if($log->isPending())
                            <a href="{{ route('drms.admin.verify.log', $log->id) }}"
                               class="inline-flex items-center px-3 py-1 rounded text-xs font-semibold border border-transparent bg-blue-500 hover:bg-blue-600 text-white">Verifikasi</a>
                        @else
                            <a href="{{ route('drms.admin.verify.log', $log->id) }}"
                               class="inline-flex items-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
                <div class="text-4xl mb-2">📭</div>
                <p>Tidak ada log yang ditemukan.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $logs->links() }}
    </div>
</div>
@endsection