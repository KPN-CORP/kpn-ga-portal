@extends('layouts.app_car_sidebar')
@section('title', 'My Requests')

@section('styles')
<style>
    [x-cloak] { display: none !important; }
</style>
@endsection

@section('content')
<div class="space-y-6 text-sm text-gray-800 font-sans" 
     x-data="requestModal()" 
     x-init="if({{ $errors->any() ? 'true' : 'false' }}) createModalOpen = true">
     
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">My Requests</h2>
            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                Personal Requests
            </span>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            <button @click="openCreateModal()" class="flex-1 sm:flex-none inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition">
                + Buat Permintaan
            </button>
            <x-tombol-filter :nama="['search','status','dari','sampai']" class="flex-1 sm:flex-none" />
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif

    {{-- Filter Section --}}
    <div id="filterSection" class="bg-white border rounded-xl p-4 hidden">
        <form method="GET" action="{{ route('drms.requests.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label class="text-sm font-medium text-gray-600">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari tujuan / no. request" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium text-gray-600">Status</label>
                <select name="status" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    <option value="pending_l1" {{ request('status')=='pending_l1'?'selected':'' }}>Pending L1</option>
                    <option value="approved_l1" {{ request('status')=='approved_l1'?'selected':'' }}>Disetujui Atasan</option>
                    <option value="rejected_l1" {{ request('status')=='rejected_l1'?'selected':'' }}>Ditolak Atasan</option>
                    <option value="approved_admin" {{ request('status')=='approved_admin'?'selected':'' }}>Disetujui GA</option>
                    <option value="rejected_admin" {{ request('status')=='rejected_admin'?'selected':'' }}>Ditolak GA</option>
                    <option value="completed" {{ request('status')=='completed'?'selected':'' }}>Selesai</option>
                    <option value="cancelled" {{ request('status')=='cancelled'?'selected':'' }}>Dibatalkan</option>
                </select>
            </div>
            <div>
                <label class="text-sm font-medium text-gray-600">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium text-gray-600">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="lg:col-span-3 flex flex-col sm:flex-row gap-2 justify-end">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Apply</button>
                <a href="{{ route('drms.requests.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center">Reset</a>
            </div>
        </form>
    </div>

    {{-- TABEL DESKTOP --}}
    <div class="hidden md:block bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">No. Request</th>
                    <th class="px-4 py-3 text-left">Tipe</th>
                    <th class="px-4 py-3 text-left">Tanggal</th>
                    <th class="px-4 py-3 text-left">Perjalanan</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($requests as $item)
                @php
                    $usageFormatted = \Carbon\Carbon::parse($item->usage_date)->format('d/m/Y') . ' ' . $item->start_time;
                    $returnFormatted = $item->return_date ? \Carbon\Carbon::parse($item->return_date)->format('d/m/Y') . ' ' . $item->end_time : null;
                    $tujuanFull = $item->pickup_location . ' → ' . $item->destination;
                    $statusColors = [
                        'pending_l1' => 'bg-yellow-100 text-yellow-800',
                        'approved_l1' => 'bg-blue-100 text-blue-800',
                        'rejected_l1' => 'bg-red-100 text-red-800',
                        'approved_admin' => 'bg-green-100 text-green-800',
                        'rejected_admin' => 'bg-red-100 text-red-800',
                        'completed' => 'bg-gray-100 text-gray-800',
                        'cancelled' => 'bg-gray-200 text-gray-600'
                    ];
                    $statusLabels = [
                        'pending_l1' => 'Pending L1',
                        'approved_l1' => 'Disetujui Atasan',
                        'rejected_l1' => 'Ditolak Atasan',
                        'approved_admin' => 'Disetujui GA',
                        'rejected_admin' => 'Ditolak GA',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan'
                    ];
                    $detailData = [
                        'request_no' => $item->request_no,
                        'requester' => ['name' => $item->requester->name],
                        'created_at' => $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') : null,
                        'trip_type' => $item->trip_type,
                        'distance_type' => $item->distance_type,
                        'usage_date' => \Carbon\Carbon::parse($item->usage_date)->format('d/m/Y'),
                        'start_time' => $item->start_time,
                        'return_date' => $item->return_date ? \Carbon\Carbon::parse($item->return_date)->format('d/m/Y') : null,
                        'end_time' => $item->end_time,
                        'pickup_location' => $item->pickup_location,
                        'pickup_maps_link' => $item->pickup_maps_link,
                        'destination' => $item->destination,
                        'destination_maps_link' => $item->destination_maps_link,
                        'purpose' => $item->purpose,
                        'attachments' => $item->attachmentsForJs(),
                        'can_cancel' => $item->canBeCancelledByRequester(),
                        'cancel_url' => route('drms.requests.cancel', $item->id),
                        'status' => $item->status,
                        'approver_l1' => $item->approverL1 ? ['name' => $item->approverL1->name, 'approved_l1_at' => $item->approved_l1_at ? \Carbon\Carbon::parse($item->approved_l1_at)->format('d/m/Y H:i') : null] : null,
                        'admin' => $item->admin ? ['name' => $item->admin->name, 'approved_admin_at' => $item->approved_admin_at ? \Carbon\Carbon::parse($item->approved_admin_at)->format('d/m/Y H:i') : null] : null,
                        'rejection_reason' => $item->rejection_reason,
                        'transport_type' => $item->transport_type,
                        'driver' => $item->driver ? ['name' => $item->driver->name, 'phone' => $item->driver->phone] : null,
                        'vehicle' => $item->vehicle ? ['type' => $item->vehicle->type, 'plate_number' => $item->vehicle->plate_number] : null,
                        'vouchers' => $item->vouchers->map(fn($v) => ['code' => $v->code, 'type' => $v->type, 'nominal' => $v->nominal, 'beban_bu' => $v->inputBusinessUnit->nama_bisnis_unit ?? null])->values(),
                    ];
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-sm">{{ $item->request_no }}</td>
                    <td class="px-4 py-3">
                        @if($item->trip_type === 'round_trip')
                            <span class="px-2 py-1 rounded-full text-xs bg-purple-100 text-purple-800">Pulang Pergi</span>
                        @else
                            <span class="px-2 py-1 rounded-full text-xs bg-gray-100 text-gray-800">Sekali Jalan</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        {{ $usageFormatted }}
                        @if($item->trip_type === 'round_trip' && $item->return_date)
                            <br><span class="text-xs text-gray-500"> → {{ $returnFormatted }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium">{{ $tujuanFull }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $statusColors[$item->status] ?? 'bg-gray-100 text-gray-800' }}">
                            {{ $statusLabels[$item->status] ?? ucfirst($item->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <button @click="openDetailModal({{ json_encode($detailData) }})" class="px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-gray-500">
                        @if(request()->hasAny(['search', 'status', 'dari', 'sampai']))
                        Data tidak ditemukan
                        @else
                        Belum ada permintaan
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MOBILE & TABLET --}}
    <div class="block md:hidden bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-xs border-collapse">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-3 py-2 text-left">No. Request</th>
                    <th class="px-3 py-2 text-left">Tanggal</th>
                    <th class="px-3 py-2 text-left">Tujuan</th>
                    <th class="px-3 py-2 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $index => $item)
                @php
                    $start = \Carbon\Carbon::parse($item->usage_date)->format('d/m/Y') . ' ' . $item->start_time;
                    $end = $item->return_date 
                        ? \Carbon\Carbon::parse($item->return_date)->format('d/m/Y') . ' ' . $item->end_time 
                        : null;
                    $statusLabels = [
                        'pending_l1' => 'Pending L1',
                        'approved_l1' => 'Disetujui Atasan',
                        'rejected_l1' => 'Ditolak Atasan',
                        'approved_admin' => 'Disetujui GA',
                        'rejected_admin' => 'Ditolak GA',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan'
                    ];
                    $detailData = [
                        'request_no' => $item->request_no,
                        'requester' => ['name' => $item->requester->name],
                        'created_at' => $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') : null,
                        'trip_type' => $item->trip_type,
                        'distance_type' => $item->distance_type,
                        'usage_date' => \Carbon\Carbon::parse($item->usage_date)->format('d/m/Y'),
                        'start_time' => $item->start_time,
                        'return_date' => $item->return_date ? \Carbon\Carbon::parse($item->return_date)->format('d/m/Y') : null,
                        'end_time' => $item->end_time,
                        'pickup_location' => $item->pickup_location,
                        'pickup_maps_link' => $item->pickup_maps_link,
                        'destination' => $item->destination,
                        'destination_maps_link' => $item->destination_maps_link,
                        'purpose' => $item->purpose,
                        'attachments' => $item->attachmentsForJs(),
                        'can_cancel' => $item->canBeCancelledByRequester(),
                        'cancel_url' => route('drms.requests.cancel', $item->id),
                        'status' => $item->status,
                        'approver_l1' => $item->approverL1 ? ['name' => $item->approverL1->name, 'approved_l1_at' => $item->approved_l1_at ? \Carbon\Carbon::parse($item->approved_l1_at)->format('d/m/Y H:i') : null] : null,
                        'admin' => $item->admin ? ['name' => $item->admin->name, 'approved_admin_at' => $item->approved_admin_at ? \Carbon\Carbon::parse($item->approved_admin_at)->format('d/m/Y H:i') : null] : null,
                        'rejection_reason' => $item->rejection_reason,
                        'transport_type' => $item->transport_type,
                        'driver' => $item->driver ? ['name' => $item->driver->name, 'phone' => $item->driver->phone] : null,
                        'vehicle' => $item->vehicle ? ['type' => $item->vehicle->type, 'plate_number' => $item->vehicle->plate_number] : null,
                        'vouchers' => $item->vouchers->map(fn($v) => ['code' => $v->code, 'type' => $v->type, 'nominal' => $v->nominal, 'beban_bu' => $v->inputBusinessUnit->nama_bisnis_unit ?? null])->values(),
                    ];
                @endphp
                <tr class="border-t {{ $loop->first ? '' : 'border-t-2 border-gray-300' }}">
                    <td class="px-3 pt-3 pb-1 font-mono font-semibold">{{ $item->request_no }}</td>
                    <td class="px-3 pt-3 pb-1">{{ $start }}</td>
                    <td class="px-3 pt-3 pb-1">{{ $item->pickup_location }}</td>
                    <td class="px-3 pt-3 pb-1 text-right">
                        <button @click="openDetailModal({{ json_encode($detailData) }})" class="px-2 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</button>
                    </td>
                </tr>
                <tr class="bg-gray-50 border-b">
                    <td class="px-3 pb-3 pt-0 text-gray-500 text-[11px]">
                        {{ $item->trip_type === 'round_trip' ? 'Pulang Pergi' : 'Sekali Jalan' }}
                    </td>
                    <td class="px-3 pb-3 pt-0 text-gray-500 text-[11px]">
                        {{ $end ?? '-' }}
                    </td>
                    <td class="px-3 pb-3 pt-0 text-gray-500 text-[11px]">
                        {{ $item->destination }}
                    </td>
                    <td class="px-3 pb-3 pt-0 text-right">
                        <span class="text-[11px] font-semibold text-gray-700">
                            {{ $statusLabels[$item->status] ?? $item->status }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="py-6 text-center text-gray-500">Belum ada permintaan</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requests->hasPages())
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif

    {{-- MODAL CREATE (drawer di desktop, bottom-sheet di HP) --}}
    <div x-show="createModalOpen" x-cloak style="display:none"
         x-transition.opacity.duration.200ms
         @keydown.escape.window="createModalOpen = false; detailModalOpen = false"
         x-effect="document.body.style.overflow = (createModalOpen || detailModalOpen) ? 'hidden' : ''"
         class="fixed inset-0 z-[70] flex items-end sm:items-stretch sm:justify-end bg-slate-900/40">
        <div class="absolute inset-0" @click="createModalOpen = false"></div>

        <form method="POST" action="{{ route('drms.requests.store') }}" enctype="multipart/form-data"
              x-data="{ sending: false }"
              x-show="createModalOpen"
              x-transition:enter="transition ease-out duration-200"
              x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-full"
              x-transition:enter-end="translate-y-0 sm:translate-x-0"
              x-transition:leave="transition ease-in duration-200"
              x-transition:leave-start="translate-y-0 sm:translate-x-0"
              x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-full"
              @submit="if (sending) { $event.preventDefault(); return; } sending = true"
              class="relative flex flex-col w-full sm:max-w-lg max-h-[92%] sm:max-h-full sm:h-full bg-white rounded-t-2xl sm:rounded-none shadow-2xl">
            @csrf

            {{-- HEADER --}}
            <div class="flex items-start justify-between gap-4 px-5 pt-5 pb-4 border-b soft-border-bottom">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Buat Permintaan Transportasi</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Isi data perjalanan, lalu ajukan ke atasan</p>
                </div>
                <button type="button" @click="createModalOpen = false"
                        class="h-8 w-8 -mr-1 rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                        aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- ISI FORM (scroll di sini, header & footer tetap) --}}
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 py-4 bg-slate-50/60">
                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm">
                        <ul class="list-disc pl-5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Tipe Perjalanan</label>
                    <div class="flex space-x-4">
                        <label class="inline-flex items-center">
                            <input type="radio" name="trip_type" value="one_way" x-model="tripType" @change="toggleRoundTrip(false)" checked> Sekali Jalan
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="trip_type" value="round_trip" x-model="tripType" @change="toggleRoundTrip(true)"> Pulang Pergi
                        </label>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Jenis Dinas</label>
                    <div class="flex space-x-4">
                        <label class="inline-flex items-center">
                            <input type="radio" name="distance_type" value="jarak_dekat" {{ old('distance_type') == 'jarak_dekat' ? 'checked' : '' }} required> Dinas Jarak Dekat
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="distance_type" value="jarak_jauh" {{ old('distance_type') == 'jarak_jauh' ? 'checked' : '' }}> Dinas Jarak Jauh
                        </label>
                    </div>
                    @error('distance_type')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Tanggal Penggunaan</label>
                        <input type="date" name="usage_date" value="{{ old('usage_date') }}" class="w-full border rounded-lg px-3 py-2 text-sm" required>
                    </div>
                    <div x-show="isRoundTrip" x-cloak>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Tanggal Kembali</label>
                        <input type="date" name="return_date" value="{{ old('return_date') }}" class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Jam Berangkat</label>
                        <div class="flex gap-2">
                            <select name="start_hour" class="w-1/2 border rounded-lg px-3 py-2 text-sm" required>
                                <option value="">Jam</option>
                                @for ($i = 0; $i <= 23; $i++)
                                    <option value="{{ $i }}" {{ old('start_hour') == (string)$i ? 'selected' : '' }}>{{ sprintf('%02d', $i) }}</option>
                                @endfor
                            </select>
                            <select name="start_minute" class="w-1/2 border rounded-lg px-3 py-2 text-sm" required>
                                <option value="">Menit</option>
                                @for ($i = 0; $i <= 59; $i++)
                                    <option value="{{ $i }}" {{ old('start_minute') == (string)$i ? 'selected' : '' }}>{{ sprintf('%02d', $i) }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Jam Selesai (Perkiraan)</label>
                        <div class="flex gap-2">
                            <select name="end_hour" class="w-1/2 border rounded-lg px-3 py-2 text-sm" required>
                                <option value="">Jam</option>
                                @for ($i = 0; $i <= 23; $i++)
                                    <option value="{{ $i }}" {{ old('end_hour') == (string)$i ? 'selected' : '' }}>{{ sprintf('%02d', $i) }}</option>
                                @endfor
                            </select>
                            <select name="end_minute" class="w-1/2 border rounded-lg px-3 py-2 text-sm" required>
                                <option value="">Menit</option>
                                @for ($i = 0; $i <= 59; $i++)
                                    <option value="{{ $i }}" {{ old('end_minute') == (string)$i ? 'selected' : '' }}>{{ sprintf('%02d', $i) }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                </div>
                <!-- Lokasi Penjemputan -->
                <div class="mb-4 mt-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Lokasi Penjemputan</label>
                    <div class="flex gap-2">
                        <input type="text" name="pickup_location" id="pickup_location" value="{{ old('pickup_location') }}" class="flex-1 border rounded-lg px-3 py-2 text-sm" placeholder="Ketik alamat lengkap" required>
                        <button type="button" onclick="openMaps(document.getElementById('pickup_location').value)" class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-lg text-sm" title="Buka Google Maps">🗺️ Maps</button>
                    </div>
                    <div class="mt-2 text-gray-500 text-xs flex items-center gap-1">
                        <span>🔗</span>
                        <input type="url" name="pickup_maps_link" id="pickup_maps_link" value="{{ old('pickup_maps_link') }}" class="flex-1 border rounded-lg px-3 py-2 text-sm bg-gray-50" placeholder="Link Google Maps (wajib)" required>
                    </div>
                </div>
                <!-- Tujuan -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Tujuan</label>
                    <div class="flex gap-2">
                        <input type="text" name="destination" id="destination" value="{{ old('destination') }}" class="flex-1 border rounded-lg px-3 py-2 text-sm" placeholder="Ketik alamat lengkap" required>
                        <button type="button" onclick="openMaps(document.getElementById('destination').value)" class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-lg text-sm" title="Buka Google Maps">🗺️ Maps</button>
                    </div>
                    <div class="mt-2 text-gray-500 text-xs flex items-center gap-1">
                        <span>🔗</span>
                        <input type="url" name="destination_maps_link" id="destination_maps_link" value="{{ old('destination_maps_link') }}" class="flex-1 border rounded-lg px-3 py-2 text-sm bg-gray-50" placeholder="Link Google Maps (wajib)" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Keperluan <span class="text-red-500">*</span></label>
                    <textarea name="purpose" rows="3" class="w-full border rounded-lg px-3 py-2 text-sm" required>{{ old('purpose') }}</textarea>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Lampiran <span class="text-gray-400 font-normal">(opsional - PDF/JPG/PNG, maks 3 file @ 5 MB)</span></label>
                    <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="flex items-center justify-end gap-2 px-5 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] border-t soft-border-top bg-white">
                <button type="button" @click="createModalOpen = false"
                        class="px-4 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 transition">Batal</button>
                <button type="submit" :disabled="sending"
                        class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-text="sending ? 'Mengirim...' : 'Ajukan'">Ajukan</span>
                </button>
            </div>
        </form>
    </div>

    {{-- MODAL DETAIL --}}
    <div x-show="detailModalOpen" x-cloak style="display:none"
         x-transition.opacity.duration.200ms
         @keydown.escape.window="detailModalOpen = false"
         class="fixed inset-0 z-[70] flex items-end sm:items-stretch sm:justify-end bg-slate-900/40">
        <div class="absolute inset-0" @click="detailModalOpen = false"></div>
        <div x-show="detailModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-full"
             x-transition:enter-end="translate-y-0 sm:translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-y-0 sm:translate-x-0"
             x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-full"
             class="relative flex flex-col w-full sm:max-w-lg max-h-[92%] sm:max-h-full sm:h-full bg-white rounded-t-2xl sm:rounded-none shadow-2xl">
            <div class="flex items-start justify-between gap-4 px-5 pt-5 pb-4 border-b soft-border-bottom">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Detail Permintaan</h3>
                    <p class="text-xs text-slate-500 mt-0.5 font-mono" x-text="detailItem.request_no"></p>
                </div>
                <button type="button" @click="detailModalOpen = false"
                        class="h-8 w-8 -mr-1 rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                        aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 py-4">
            <table class="w-full text-sm border-collapse">
                <tbody>
                    <tr class="border-b border-gray-100"><td class="py-2 w-1/3 text-gray-500 font-medium">No. Request</td><td class="py-2 font-medium" x-text="detailItem.request_no"></td></tr>
                    <tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Pemohon</td><td class="py-2"><span x-text="detailItem.requester?.name ?? '-'"></span><span x-show="detailItem.created_at" class="text-gray-400 text-xs ml-1" x-text="'(' + detailItem.created_at + ')'"></span></td></tr>
                    <tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Tipe Perjalanan</td><td class="py-2" x-text="detailItem.trip_type === 'round_trip' ? 'Pulang Pergi' : 'Sekali Jalan'"></td></tr>
                    <template x-if="detailItem.distance_type"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Jenis Dinas</td><td class="py-2" x-text="detailItem.distance_type === 'jarak_jauh' ? 'Dinas Jarak Jauh' : 'Dinas Jarak Dekat'"></td></tr></template>
                    <tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Tanggal &amp; Jam</td>
                        <td class="py-2">
                            <template x-if="detailItem.trip_type === 'round_trip' && detailItem.return_date">
                                <span x-text="detailItem.usage_date + ' ' + detailItem.start_time + ' sampai ' + detailItem.return_date + ' ' + detailItem.end_time"></span>
                            </template>
                            <template x-if="detailItem.trip_type !== 'round_trip' || !detailItem.return_date">
                                <span x-text="detailItem.usage_date + ' ' + detailItem.start_time + ' - ' + detailItem.end_time"></span>
                            </template>
                        </td>
                    </tr>
                    <tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Lokasi Penjemputan</td><td class="py-2" x-text="detailItem.pickup_location"></td></tr>
                    <template x-if="detailItem.pickup_maps_link"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Link Maps Penjemputan</td><td class="py-2"><a :href="detailItem.pickup_maps_link" target="_blank" class="text-blue-600 underline">Buka Maps</a></td></tr></template>
                    <tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Tujuan</td><td class="py-2" x-text="detailItem.destination"></td></tr>
                    <template x-if="detailItem.destination_maps_link"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Link Maps Tujuan</td><td class="py-2"><a :href="detailItem.destination_maps_link" target="_blank" class="text-blue-600 underline">Buka Maps</a></td></tr></template>
                    <tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Keperluan</td><td class="py-2" x-text="detailItem.purpose ?? '-'"></td></tr>
                    <template x-if="detailItem.attachments && detailItem.attachments.length > 0"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium align-top">Lampiran</td><td class="py-2">
                        <template x-for="a in detailItem.attachments" :key="a.url"><div class="mb-1"><a :href="a.url" target="_blank" rel="noopener" class="text-blue-600 underline" x-text="'📎 ' + a.name"></a></div></template>
                    </td></tr></template>
                    <tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Status</td>
                        <td class="py-2">
                            <span class="px-2 py-1 rounded-full text-xs font-semibold" :class="{
                                'bg-yellow-100 text-yellow-800': detailItem.status === 'pending_l1',
                                'bg-blue-100 text-blue-800': detailItem.status === 'approved_l1',
                                'bg-red-100 text-red-800': detailItem.status === 'rejected_l1' || detailItem.status === 'rejected_admin',
                                'bg-green-100 text-green-800': detailItem.status === 'approved_admin',
                                'bg-gray-100 text-gray-800': detailItem.status === 'completed' || detailItem.status === 'cancelled'
                            }" x-text="{
                                'pending_l1': 'Pending L1',
                                'approved_l1': 'Disetujui Atasan',
                                'rejected_l1': 'Ditolak Atasan',
                                'approved_admin': 'Disetujui GA',
                                'rejected_admin': 'Ditolak GA',
                                'completed': 'Selesai',
                                'cancelled': 'Dibatalkan'
                            }[detailItem.status] || detailItem.status"></span>
                        </td>
                    </tr>
                    <template x-if="detailItem.approver_l1"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Proses L1</td><td class="py-2" x-text="detailItem.approver_l1.name + (detailItem.approver_l1.approved_l1_at ? ' (' + detailItem.approver_l1.approved_l1_at + ')' : '')"></td></tr></template>
                    <template x-if="detailItem.admin"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Proses GA</td><td class="py-2" x-text="detailItem.admin.name + (detailItem.admin.approved_admin_at ? ' (' + detailItem.admin.approved_admin_at + ')' : '')"></td></tr></template>
                    <template x-if="detailItem.rejection_reason"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Catatan</td><td class="py-2 text-red-600" x-text="detailItem.rejection_reason"></td></tr></template>
                    <template x-if="detailItem.transport_type"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Jenis Transportasi</td><td class="py-2" x-text="detailItem.transport_type == 'company_driver' ? 'Driver Perusahaan' : (detailItem.transport_type == 'voucher' ? 'Voucher' : 'Rental')"></td></tr></template>
                    <template x-if="detailItem.driver"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Driver</td><td class="py-2" x-text="detailItem.driver.name + ' (' + (detailItem.driver.phone || '-') + ')'"></td></tr></template>
                    <template x-if="detailItem.vehicle"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium">Kendaraan</td><td class="py-2" x-text="detailItem.vehicle.type + ' - ' + detailItem.vehicle.plate_number"></td></tr></template>
                    <template x-if="detailItem.vouchers && detailItem.vouchers.length > 0"><tr class="border-b border-gray-100"><td class="py-2 text-gray-500 font-medium align-top">Voucher</td><td class="py-2">
                        <template x-for="v in detailItem.vouchers" :key="v.code">
                            <div class="mb-1">
                                <div x-text="v.code + ' (' + v.type + ') Rp ' + new Intl.NumberFormat('id-ID').format(v.nominal)"></div>
                                <template x-if="v.beban_bu"><div class="text-sm text-gray-600" x-text="'Beban BU: ' + v.beban_bu"></div></template>
                            </div>
                        </template>
                    </td></tr></template>
                </tbody>
            </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 px-5 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] border-t soft-border-top bg-white">
                <template x-if="detailItem.can_cancel">
                    <form :action="detailItem.cancel_url" method="POST" class="flex flex-wrap items-center gap-2"
                          onsubmit="return confirm('Batalkan permintaan ini? Tindakan ini tidak dapat diurungkan.')">
                        @csrf
                        <input type="text" name="cancel_reason" maxlength="500" placeholder="Alasan (opsional)" class="border rounded-lg px-3 py-2 text-sm">
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold">Batalkan Pengajuan</button>
                    </form>
                </template>
                <button type="button" @click="detailModalOpen = false" class="ml-auto px-4 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 transition">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function requestModal() {
    return {
        createModalOpen: false,
        detailModalOpen: false,
        detailItem: {},
        tripType: 'one_way',
        isRoundTrip: false,
        openCreateModal() { this.createModalOpen = true; },
        openDetailModal(item) {
            this.detailItem = item;
            this.detailModalOpen = true;
        },
        toggleRoundTrip(val) {
            this.isRoundTrip = val;
        }
    }
}

function openMaps(address) {
    if (address && address.trim() !== '') {
        window.open(`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`, '_blank');
    } else {
        alert('Masukkan alamat terlebih dahulu.');
    }
}

function autoFillMapsLink(addressInputId, linkInputId) {
    const addressInput = document.getElementById(addressInputId);
    const linkInput = document.getElementById(linkInputId);
    if (!addressInput || !linkInput) return;

    addressInput.addEventListener('blur', function() {
        const address = this.value.trim();
        // Isi link hanya jika kolom link masih kosong (belum diisi manual)
        if (address !== '' && linkInput.value.trim() === '') {
            linkInput.value = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('toggleFilterBtn')?.addEventListener('click', () => {
        document.getElementById('filterSection').classList.toggle('hidden');
    });

    autoFillMapsLink('pickup_location', 'pickup_maps_link');
    autoFillMapsLink('destination', 'destination_maps_link');
});
</script>
@endsection