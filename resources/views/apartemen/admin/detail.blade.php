@extends('layouts.app_apartadmin_sidebar')
@section('title', 'Detail Permintaan')
@section('content')
<div class="w-full">

    {{-- HEADER --}}
    <x-apartemen.page-header title="Detail Permintaan" subtitle="Lihat detail lengkap permintaan apartemen" icon="fa-file-lines">
        <a href="{{ route('apartemen.admin.index') }}" class="ap-btn ap-btn-lg ap-btn-ghost w-full sm:w-auto"><i class="fas fa-arrow-left"></i>Kembali ke daftar</a>
    </x-apartemen.page-header>

    {{-- MAIN CONTENT --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- LEFT COLUMN --}}
        <div class="lg:col-span-2 space-y-6">
            
            {{-- REQUEST DETAILS --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="p-6">
                    <div class="flex justify-between items-start mb-6">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">Detail Permintaan</h2>
                            <p class="text-sm text-gray-500 mt-1">ID: #{{ str_pad($request->id, 6, '0', STR_PAD_LEFT) }}</p>
                        </div>
                        @switch($request->status)
                            @case('PENDING')
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Menunggu Approval
                                </span>
                                @break
                            @case('APPROVED')
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Disetujui
                                </span>
                                @break
                            @case('REJECTED')
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    Ditolak
                                </span>
                                @break
                        @endswitch
                    </div>
                    
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-500 mb-1">Pemohon</label>
                                <p class="font-medium text-gray-900">{{ $request->user->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-500 mb-1">Tanggal Pengajuan</label>
                                <p class="font-medium text-gray-900">{{ $request->created_at->format('d F Y H:i') }}</p>
                            </div>
                        </div>

                        @if($request->alasan)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">Alasan Pengajuan</label>
                            <div class="mt-1 p-3 bg-gray-50 rounded-lg">
                                <p class="text-gray-700">{{ $request->alasan }}</p>
                            </div>
                        </div>
                        @endif

                        @if($request->status == 'APPROVED' && $request->approved_at)
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-500 mb-1">Disetujui Oleh</label>
                                <p class="font-medium text-gray-900">{{ $request->approved_by ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-500 mb-1">Tanggal Disetujui</label>
                                <p class="font-medium text-gray-900">{{ $request->approved_at->format('d F Y H:i') }}</p>
                            </div>
                        </div>
                        @endif

                        @if($request->status == 'REJECTED')
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">Alasan Penolakan</label>
                            <div class="mt-1 p-3 bg-red-50 rounded-lg border border-red-100">
                                <p class="text-red-700">{{ $request->reject_reason }}</p>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- PENGHUNI LIST --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-lg font-semibold text-gray-800">Daftar Penghuni</h2>
                        <span class="text-sm font-medium text-gray-700 bg-gray-100 px-3 py-1 rounded-full">
                            {{ $request->penghuni->count() }} orang
                        </span>
                    </div>

                    <div class="space-y-4">
                        @foreach($request->penghuni as $penghuni)
                        <div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h4 class="font-medium text-gray-900">{{ $penghuni->nama }}</h4>
                                    <p class="text-sm text-gray-500 mt-1">{{ $penghuni->id_karyawan }}</p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    @if($penghuni->unit_kerja)
                                    <span class="text-xs font-medium text-gray-600 bg-gray-100 px-2 py-1 rounded">
                                        {{ $penghuni->unit_kerja }}
                                    </span>
                                    @endif
                                    @if($penghuni->gol)
                                    <span class="text-xs font-medium text-gray-600 bg-gray-100 px-2 py-1 rounded">
                                        Gol. {{ $penghuni->gol }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                                <div>
                                    <label class="text-gray-500">Mulai</label>
                                    <p class="font-medium">{{ \Carbon\Carbon::parse($penghuni->tanggal_mulai)->format('d/m/Y') }}</p>
                                </div>
                                <div>
                                    <label class="text-gray-500">Selesai</label>
                                    <p class="font-medium">{{ \Carbon\Carbon::parse($penghuni->tanggal_selesai)->format('d/m/Y') }}</p>
                                </div>
                                <div>
                                    <label class="text-gray-500">No. HP</label>
                                    <p class="font-medium">{{ $penghuni->no_hp ?? '-' }}</p>
                                </div>
                                <!-- <div>
                                    <label class="text-gray-500">Status</label>
                                    <p class="font-medium">
                                        @if($penghuni->status == 'AKTIF')
                                            <span class="text-green-600">Aktif</span>
                                        @elseif($penghuni->status == 'SELESAI')
                                            <span class="text-gray-600">Selesai</span>
                                        @else
                                            <span class="text-gray-600">{{ $penghuni->status }}</span>
                                        @endif
                                    </p>
                                </div> -->
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>

        {{-- RIGHT COLUMN --}}
        <div class="space-y-6">
            
            {{-- UNIT INFORMATION --}}
            @if($request->status == 'APPROVED' && count($units) > 0)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Penempatan Unit</h2>
                    
                    <div class="space-y-4">
                        @foreach($units as $assign)
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h4 class="font-medium text-gray-900">{{ $assign->unit->apartemen->nama_apartemen ?? 'N/A' }}</h4>
                                    <p class="text-sm text-gray-500">Unit: {{ $assign->unit->nomor_unit ?? 'N/A' }}</p>
                                </div>
                                <span class="text-xs font-medium text-green-600 bg-green-100 px-2 py-1 rounded">
                                    {{ $assign->penghuni->where('status', 'AKTIF')->count() }} aktif
                                </span>
                            </div>
                            
                            <div class="text-sm text-gray-600 mb-3">
                                Kapasitas: {{ $assign->unit->kapasitas }} orang
                            </div>
                            
                            <div class="text-sm">
                                <div class="flex justify-between mb-1">
                                    <span class="text-gray-500">Periode:</span>
                                    <span class="font-medium">{{ $assign->tanggal_mulai->format('d/m/Y') }} - {{ $assign->tanggal_selesai->format('d/m/Y') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-500">Status:</span>
                                    <span class="font-medium">
                                        @if($assign->status == 'AKTIF')
                                            <span class="text-green-600">Aktif</span>
                                        @elseif($assign->status == 'SELESAI')
                                            <span class="text-gray-600">Selesai</span>
                                        @else
                                            {{ $assign->status }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- QUICK INFO --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Informasi</h2>
                    
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">Total Penghuni</label>
                            <p class="font-medium text-gray-900">{{ $request->penghuni->count() }} orang</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">Status Request</label>
                            <p class="font-medium text-gray-900">
                                @switch($request->status)
                                    @case('PENDING') <span class="text-yellow-600">Pending</span> @break
                                    @case('APPROVED') <span class="text-green-600">Disetujui</span> @break
                                    @case('REJECTED') <span class="text-red-600">Ditolak</span> @break
                                @endswitch
                            </p>
                        </div>
                        
                        @if($request->status == 'APPROVED' && count($units) > 0)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">Unit Ditempati</label>
                            <p class="font-medium text-gray-900">{{ count($units) }} unit</p>
                        </div>
                        @endif
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">Durasi (requested)</label>
                            @php
                                $firstPenghuni = $request->penghuni->first();
                            @endphp
                            @if($firstPenghuni)
                            <p class="font-medium text-gray-900">
                                {{ \Carbon\Carbon::parse($firstPenghuni->tanggal_mulai)->diffInDays($firstPenghuni->tanggal_selesai) }} hari
                            </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- ACTIONS --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                <div class="p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Aksi</h2>
                    
                    <div class="space-y-3">
                        @if($request->status == 'PENDING')
                        <a href="{{ route('apartemen.admin.approve', $request->id) }}" 
                           class="w-full flex items-center justify-center px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Review & Approval
                        </a>
                        @endif

                        <a href="{{ route('apartemen.admin.index') }}" 
                           class="w-full flex items-center justify-center px-4 py-3 border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 rounded-lg text-sm font-medium transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            Kembali ke Daftar
                        </a>

                        @if($request->status == 'APPROVED' && count($units) > 0)
                        <div class="pt-4 border-t border-gray-200">
                            <h3 class="text-sm font-medium text-gray-700 mb-2">Monitoring Penghuni</h3>
                            <a href="{{ route('apartemen.admin.monitoring') }}?search={{ $request->penghuni->first()->nama ?? '' }}" 
                               class="w-full flex items-center justify-center px-4 py-2 border border-blue-300 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-sm font-medium transition-colors">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-10A2.5 2.5 0 1121 10.5 2.5 2.5 0 0118.5 8z" />
                                </svg>
                                Lihat di Monitoring
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection