@extends('layouts.app_car_drive_sidebar')
@section('title', 'Servis & Perbaikan')

@section('content')
@php
    $flowLabels = ['open' => 'Menunggu Approval', 'progress' => 'Dalam Proses', 'done' => 'Selesai', 'rejected' => 'Ditolak'];
    $flowColors = ['open' => 'bg-amber-100 text-amber-800', 'progress' => 'bg-blue-100 text-blue-800', 'done' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-rose-100 text-rose-800'];
@endphp
<div class="mx-auto max-w-5xl px-1 sm:px-4 py-2">
    <div class="drv-page-head mb-5">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-blue-100 text-xs uppercase tracking-wider">Kendaraan</p>
                <h1 class="text-2xl sm:text-3xl font-bold">Servis &amp; Perbaikan</h1>
                <p class="text-blue-100 text-sm mt-1">Ajukan servis rutin atau laporkan kerusakan, pantau statusnya di sini.</p>
            </div>
            <a href="{{ route('drms.driver.service.create') }}" class="drv-btn bg-white text-blue-700 hover:bg-blue-50">
                <i class="fas fa-plus"></i> Ajukan Baru
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-start gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl mb-4"><i class="fas fa-circle-check mt-0.5"></i><span>{{ session('success') }}</span></div>
    @endif
    @if(session('error'))
        <div class="flex items-start gap-3 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl mb-4"><i class="fas fa-circle-exclamation mt-0.5"></i><span>{{ session('error') }}</span></div>
    @endif

    {{-- SERVIS RUTIN --}}
    <h2 class="text-base font-bold text-gray-800 mb-2"><i class="fas fa-oil-can text-blue-500 mr-2"></i>Servis Rutin</h2>
    <div class="drv-card overflow-hidden mb-8">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kendaraan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenis</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($services as $s)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <span class="font-medium">{{ $s->vehicle->plate_number ?? '-' }}</span>
                                <span class="text-xs text-gray-400 block">{{ $s->vehicle->type ?? '' }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $s->service_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ collect($s->service_type ?? [])->map(fn($t) => ucfirst(str_replace('_', ' ', $t)))->implode(', ') }}</td>
                            <td class="px-4 py-3">
                                <span class="drv-chip {{ $flowColors[$s->status] ?? 'bg-gray-100 text-gray-800' }}">{{ $flowLabels[$s->status] ?? $s->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('drms.driver.service.show', ['service', $s->id]) }}" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada pengajuan servis rutin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($services->hasPages())
            <div class="px-4 py-3 border-t">{{ $services->links() }}</div>
        @endif
    </div>

    {{-- PERBAIKAN --}}
    <h2 class="text-base font-bold text-gray-800 mb-2"><i class="fas fa-screwdriver-wrench text-rose-400 mr-2"></i>Perbaikan / Kerusakan</h2>
    <div class="drv-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kendaraan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Keluhan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($repairs as $r)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <span class="font-medium">{{ $r->vehicle->plate_number ?? '-' }}</span>
                                <span class="text-xs text-gray-400 block">{{ $r->vehicle->type ?? '' }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $r->report_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ \Illuminate\Support\Str::limit($r->complaint, 60) }}</td>
                            <td class="px-4 py-3">
                                <span class="drv-chip {{ $flowColors[$r->status] ?? 'bg-gray-100 text-gray-800' }}">{{ $flowLabels[$r->status] ?? $r->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('drms.driver.service.show', ['repair', $r->id]) }}" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada pengajuan perbaikan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($repairs->hasPages())
            <div class="px-4 py-3 border-t">{{ $repairs->links() }}</div>
        @endif
    </div>
</div>
@endsection
