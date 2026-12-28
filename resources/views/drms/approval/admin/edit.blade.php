@extends('layouts.app_car_sidebar')
@section('title', 'Proses Request #' . $driverRequest->request_no)

@php
    use Carbon\Carbon;
@endphp

@section('content')
@include('partials.drawer')
<div class="max-w-3xl mx-auto bg-white p-6 rounded-lg shadow">
    <h1 class="text-2xl font-bold mb-6">Proses Request #{{ $driverRequest->request_no }}</h1>

    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-6 p-4 bg-gray-50 rounded">
        <h2 class="font-semibold mb-2">Detail Permintaan</h2>
        <dl class="grid grid-cols-2 gap-2 text-sm">
            <dt>No. Request:</dt>
            <dd class="font-mono">{{ $driverRequest->request_no }}</dd>

            <dt>Pemohon:</dt>
            <dd>
                {{ $driverRequest->requester->name }}
                @if($driverRequest->created_at)
                    <span class="text-gray-500 text-xs ml-1">
                        ({{ Carbon::parse($driverRequest->created_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }})
                    </span>
                @endif
            </dd>

            <dt>BU Pemohon:</dt>
            <dd>
                @php
                    $buPemohon = $driverRequest->requester->drmsProfile->businessUnit->nama_bisnis_unit ?? '-';
                @endphp
                {{ $buPemohon }}
            </dd>

            <dt>BU Saat Ini:</dt>
            <dd>
                @php
                    $buSaatIni = $driverRequest->currentBusinessUnit->nama_bisnis_unit ?? $buPemohon;
                @endphp
                {{ $buSaatIni }}
            </dd>

            <dt>Unit/Area:</dt>
            <dd>{{ $driverRequest->requester->drmsProfile->unit ?? '-' }} / {{ $driverRequest->requester->drmsProfile->area ?? '-' }}</dd>

            <dt>Tipe Perjalanan:</dt>
            <dd>
                @if($driverRequest->trip_type === 'round_trip')
                    <span class="px-2 py-1 rounded-full text-xs bg-purple-100 text-purple-800">Pulang Pergi</span>
                @else
                    <span class="px-2 py-1 rounded-full text-xs bg-gray-100 text-gray-800">Sekali Jalan</span>
                @endif
            </dd>

            <dt>Jenis Dinas:</dt>
            <dd>
                @if($driverRequest->distance_type === 'jarak_jauh')
                    <span class="px-2 py-1 rounded-full text-xs bg-orange-100 text-orange-800">Dinas Jarak Jauh</span>
                @elseif($driverRequest->distance_type === 'jarak_dekat')
                    <span class="px-2 py-1 rounded-full text-xs bg-teal-100 text-teal-800">Dinas Jarak Dekat</span>
                @else
                    <span class="text-gray-400">-</span>
                @endif
            </dd>

            {{-- ===== TANGGAL & WAKTU (dinamis) ===== --}}
            @if($driverRequest->trip_type === 'round_trip')
                <dt>Tanggal:</dt>
                <dd>{{ Carbon::parse($driverRequest->usage_date)->format('d-m-y') }} {{ Carbon::parse($driverRequest->start_time)->format('H:i') }}</dd>

                <dt>Tanggal Kembali:</dt>
                <dd>{{ Carbon::parse($driverRequest->return_date)->format('d-m-y') }} {{ Carbon::parse($driverRequest->return_time ?? $driverRequest->end_time)->format('H:i') }}</dd>
            @else
                <dt>Tanggal:</dt>
                <dd>
                    {{ Carbon::parse($driverRequest->usage_date)->format('d-m-Y') }} 
                    {{ Carbon::parse($driverRequest->start_time)->format('H:i') }} 
                    - 
                    {{ Carbon::parse($driverRequest->end_time)->format('H:i') }}
                </dd>
            @endif

            {{-- ===== PENJEMPUTAN + LINK MAP ===== --}}
            <dt>Penjemputan:</dt>
            <dd>
                {{ $driverRequest->pickup_location }}
                @if($driverRequest->pickup_maps_link)
                    <a href="{{ $driverRequest->pickup_maps_link }}" target="_blank" 
                    class="text-blue-600 text-xs ml-1 hover:underline" title="Buka di Google Maps">
                        🗺️ Map
                    </a>
                @endif
            </dd>

            {{-- ===== TUJUAN + LINK MAP ===== --}}
            <dt>Tujuan:</dt>
            <dd>
                {{ $driverRequest->destination }}
                @if($driverRequest->destination_maps_link)
                    <a href="{{ $driverRequest->destination_maps_link }}" target="_blank" 
                    class="text-blue-600 text-xs ml-1 hover:underline" title="Buka di Google Maps">
                        🗺️ Map
                    </a>
                @endif
            </dd>

            <dt>Keperluan:</dt>
            <dd>{{ $driverRequest->purpose ?? '-' }}</dd>

            <dt>Status:</dt>
            <dd>
                @php
                    $statusLabels = [
                        'pending_l1' => 'Menunggu Approval Atasan',
                        'approved_l1' => 'Disetujui Atasan',
                        'rejected_l1' => 'Ditolak Atasan',
                        'approved_admin' => 'Disetujui GA',
                        'rejected_admin' => 'Ditolak GA',
                        'completed' => 'Selesai',
                    ];
                    $statusColors = [
                        'pending_l1' => 'bg-yellow-100 text-yellow-800',
                        'approved_l1' => 'bg-blue-100 text-blue-800',
                        'rejected_l1' => 'bg-red-100 text-red-800',
                        'approved_admin' => 'bg-green-100 text-green-800',
                        'rejected_admin' => 'bg-red-100 text-red-800',
                        'completed' => 'bg-gray-100 text-gray-800',
                    ];
                @endphp
                <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $statusColors[$driverRequest->status] ?? 'bg-gray-100 text-gray-800' }}">
                    {{ $statusLabels[$driverRequest->status] ?? ucfirst($driverRequest->status) }}
                </span>
            </dd>

            @if($driverRequest->approverL1)
                <dt>Disetujui Oleh (L1):</dt>
                <dd>
                    {{ $driverRequest->approverL1->name }}
                    @if($driverRequest->approved_l1_at)
                        ({{ Carbon::parse($driverRequest->approved_l1_at)->format('d M Y H:i') }})
                    @endif
                </dd>
            @endif

            @if($driverRequest->rejection_reason)
                <dt class="col-span-2">Alasan Penolakan:</dt>
                <dd class="col-span-2 text-red-600">{{ $driverRequest->rejection_reason }}</dd>
            @endif
        </dl>
    </div>

    {{-- FORM PROSES --}}
    <form method="POST" action="{{ route('drms.approval.admin.update', $driverRequest->id) }}" id="processForm">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Jenis Transportasi</label>
            <div class="space-y-2">
                <label class="flex items-center">
                    <input type="radio" name="transport_type" value="company_driver" class="mr-2" 
                           {{ old('transport_type', $driverRequest->transport_type) == 'company_driver' ? 'checked' : '' }} required>
                    Driver & Mobil Perusahaan
                </label>
                <label class="flex items-center">
                    <input type="radio" name="transport_type" value="voucher" class="mr-2" 
                           {{ old('transport_type', $driverRequest->transport_type) == 'voucher' ? 'checked' : '' }}>
                    Voucher (Grab/Gojek/Bluebird)
                </label>
                <label class="flex items-center">
                    <input type="radio" name="transport_type" value="rental" class="mr-2" 
                           {{ old('transport_type', $driverRequest->transport_type) == 'rental' ? 'checked' : '' }}>
                    Mobil Rental
                </label>
                <label class="flex items-center">
                    <input type="radio" name="transport_type" value="merge" class="mr-2" 
                           {{ old('transport_type') == 'merge' ? 'checked' : '' }}>
                    🔗 Gabung dengan Perjalanan Lain (searah, trip sudah jalan)
                </label>
            </div>
        </div>

        {{-- COMPANY DRIVER FIELDS --}}
        <div id="company_fields" class="{{ old('transport_type', $driverRequest->transport_type) == 'company_driver' ? '' : 'hidden' }} mb-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Pilih Driver</label>
                    <select name="driver_id" class="w-full border rounded p-2" id="driver_select">
                        <option value="">-- Pilih Driver --</option>
                        @foreach($drivers as $driver)
                            <option value="{{ $driver->id }}" 
                                    {{ old('driver_id', $driverRequest->driver_id) == $driver->id ? 'selected' : '' }}>
                                {{ $driver->name }} 
                                ({{ $driver->phone ?? '-' }}) 
                                @if($driver->businessUnit)
                                    - {{ $driver->businessUnit->nama_bisnis_unit }}
                                @endif
                                - {{ ucfirst($driver->status) }}
                                @if(isset($driverSlots[$driver->id]))
                                    - 🟢 slot bebas sampai {{ $driverSlots[$driver->id]->free_until->format('d M H:i') }} (trip {{ $driverSlots[$driver->id]->request->request_no }} lanjut)
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @if($drivers->isEmpty())
                        <p class="text-xs text-yellow-600 mt-1">Tidak ada driver tersedia untuk rentang waktu ini.</p>
                    @endif
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Pilih Kendaraan</label>
                    <select name="vehicle_id" class="w-full border rounded p-2" id="vehicle_select">
                        <option value="">-- Pilih Kendaraan --</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" 
                                    {{ old('vehicle_id', $driverRequest->vehicle_id) == $vehicle->id ? 'selected' : '' }}>
                                {{ $vehicle->type }} - {{ $vehicle->plate_number }} 
                                ({{ $vehicle->capacity }} kursi)
                                @if($vehicle->businessUnit)
                                    - {{ $vehicle->businessUnit->nama_bisnis_unit }}
                                @endif
                                - {{ ucfirst($vehicle->status) }}
                                @if(isset($vehicleSlots[$vehicle->id]))
                                    - 🟢 slot bebas sampai {{ $vehicleSlots[$vehicle->id]->free_until->format('d M H:i') }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @if($vehicles->isEmpty())
                        <p class="text-xs text-yellow-600 mt-1">Tidak ada kendaraan tersedia untuk rentang waktu ini.</p>
                    @endif
                </div>
            </div>
            <div class="mt-2 text-xs text-gray-500">
                <i class="fas fa-info-circle"></i> 
                Hanya menampilkan driver/kendaraan yang available atau tidak bentrok jadwal.
                @if(auth()->user()->hasDrmsAllBuAccess())
                    <span class="text-blue-600 font-medium">(Menampilkan dari semua Business Unit)</span>
                @else
                    <span class="text-gray-600">(Terbatas pada Business Unit request)</span>
                @endif
            </div>
        </div>

        {{-- VOUCHER FIELDS --}}
        <div id="voucher_fields" class="{{ old('transport_type', $driverRequest->transport_type) == 'voucher' ? '' : 'hidden' }} mb-4">
            <label class="block text-sm font-medium mb-1">Pilih Voucher (bisa lebih dari 1)</label>
            <p class="text-xs text-gray-600 mb-2">
                Voucher terpilih: <span id="voucherSelectedCount" class="font-semibold text-blue-600">0</span>
            </p>
            @php
                // Voucher yang sudah expired tidak boleh ditawarkan lagi, kecuali voucher
                // yang memang sudah terpasang sebelumnya di request ini (agar nilai lama tetap tampil).
                $selectableVouchers = $vouchers->filter(function ($voucher) use ($attachedVoucherIds) {
                    $isExpired = $voucher->is_expired;
                    return !$isExpired || in_array($voucher->id, $attachedVoucherIds);
                });
                // Voucher satu area dengan pemohon tampil lebih dulu; sisanya (akses lintas area) di bawahnya
                $reqArea = optional(optional($driverRequest->requester)->drmsProfile)->area;
                $selectableVouchers = $selectableVouchers->sortBy(function ($v) use ($reqArea) {
                    return [
                        (($v->area ?? '') === ($reqArea ?? '')) ? 0 : 1,
                        (string) $v->area,
                        $v->expired_at ? $v->expired_at->timestamp : PHP_INT_MAX,
                    ];
                })->values();
                $selectedVoucherIds = old('voucher_ids', $attachedVoucherIds);
            @endphp
            <div class="border rounded-lg divide-y max-h-64 overflow-y-auto">
                @foreach($selectableVouchers as $voucher)
                    @php
                        $isExpired = $voucher->is_expired;
                    @endphp
                    <label class="flex items-start gap-2 px-3 py-2 text-sm {{ $isExpired ? 'opacity-50' : 'hover:bg-gray-50 cursor-pointer' }}">
                        <input type="checkbox" name="voucher_ids[]" value="{{ $voucher->id }}" class="mt-1"
                               {{ in_array($voucher->id, $selectedVoucherIds) ? 'checked' : '' }}
                               {{ $isExpired ? 'disabled' : '' }}>
                        <span>
                            {{ $voucher->code }}
                            - {{ ucfirst($voucher->type) }}
                            (Rp {{ number_format($voucher->nominal,0,',','.') }})
                            @if($voucher->area)
                                - Area {{ $voucher->area }}
                            @endif
                            @if(($voucher->area ?? '') !== ($reqArea ?? ''))
                                <span class="text-amber-600 font-medium">[luar area pemohon]</span>
                            @endif
                            @if($voucher->businessUnit)
                                - {{ $voucher->businessUnit->nama_bisnis_unit }}
                                @if($voucher->inputBusinessUnit)
                                    ({{ $voucher->inputBusinessUnit->nama_bisnis_unit }})
                                @endif
                            @endif
                            @if($voucher->expired_at)
                                - Exp: {{ Carbon::parse($voucher->expired_at)->format('d M Y') }}
                                @if($isExpired) (Kadaluarsa) @endif
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
            @if($selectableVouchers->isEmpty())
                <p class="text-xs text-yellow-600 mt-1">Tidak ada voucher tersedia.</p>
            @endif
        </div>

        {{-- RENTAL FIELDS --}}
        <div id="rental_fields" class="{{ old('transport_type', $driverRequest->transport_type) == 'rental' ? '' : 'hidden' }} mb-4">
            <p class="text-gray-600">Untuk rental, akan diproses lebih lanjut oleh tim GA.</p>
        </div>

        {{-- MERGE FIELDS --}}
        <div id="merge_fields" class="{{ old('transport_type') == 'merge' ? '' : 'hidden' }} mb-4">
            <label class="block text-sm font-medium mb-1">Pilih Perjalanan untuk Digabung</label>
            <select name="merged_into_id" class="w-full border rounded p-2" id="merge_select">
                <option value="">-- Pilih Perjalanan --</option>
                @foreach($mergeableRequests as $trip)
                    <option value="{{ $trip->id }}" {{ old('merged_into_id') == $trip->id ? 'selected' : '' }}>
                        {{ $trip->request_no }} 
                        - {{ $trip->requester->name ?? '-' }}
                        - {{ $trip->destination }}
                        ({{ $trip->start_time }}{{ $trip->end_time ? '-'.$trip->end_time : '' }})
                        - Driver: {{ $trip->driver->name ?? '-' }}, {{ $trip->vehicle->plate_number ?? '-' }}
                    </option>
                @endforeach
            </select>
            @if($mergeableRequests->isEmpty())
                <p class="text-xs text-yellow-600 mt-1">Tidak ada perjalanan lain yang sedang jalan pada tanggal yang sama untuk digabung.</p>
            @else
                <p class="text-xs text-gray-500 mt-1">Request ini akan memakai driver &amp; kendaraan yang sama dengan perjalanan yang dipilih. Pastikan tujuannya memang searah.</p>
            @endif
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Keterangan (opsional)</label>
            <textarea name="keterangan" rows="2" class="w-full border rounded p-2" 
                      placeholder="Catatan tambahan...">{{ old('keterangan') }}</textarea>
        </div>

        <div class="flex justify-end space-x-2">
            <a href="{{ route('drms.approval.admin.index') }}" class="px-4 py-2 bg-gray-300 rounded">Batal</a>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Proses</button>
        </div>
    </form>

    {{-- Tombol Forward ke BU Lain --}}
    <div class="mt-6 pt-4 border-t">
        <button type="button" onclick="openForwardModal()"
                class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700">
            ➡️ Forward ke Business Unit Lain
        </button>
    </div>
</div>

{{-- MODAL FORWARD --}}
<div id="forwardModal" class="fixed inset-0 bg-black bg-opacity-30 hidden items-center justify-center z-50 pd" style="display: none;">
    <div class="bg-white rounded-lg p-6 w-full max-w-md pd-box">
        <h3 class="text-lg font-semibold mb-4">Alihkan ke Business Unit Lain</h3>
        <form method="POST" action="{{ route('drms.approval.admin.forward', $driverRequest->id) }}">
            @csrf
            @method('PUT')
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Dibebankan ke BU</label>
                <select name="target_business_unit_id" class="w-full border rounded-lg px-3 py-2 text-sm" required>
                    <option value="">-- Pilih BU --</option>
                    @foreach($allBusinessUnits as $bu)
                        <option value="{{ $bu->id_bisnis_unit }}">{{ $bu->nama_bisnis_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (opsional)</label>
                <textarea name="note" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm" 
                          placeholder="Tambahkan catatan untuk admin BU tujuan..."></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button data-pd-close type="button" onclick="closeForwardModal()" class="px-4 py-2 bg-gray-200 rounded-lg text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 bg-yellow-600 text-white rounded-lg text-sm">Forward</button>
            </div>
        </form>
    </div>
</div>

<script>
    // ========== TOGGLE FIELDS ==========
    const transportRadios = document.querySelectorAll('input[name="transport_type"]');
    const companyFields = document.getElementById('company_fields');
    const voucherFields = document.getElementById('voucher_fields');
    const rentalFields = document.getElementById('rental_fields');
    const mergeFields = document.getElementById('merge_fields');
    const driverSelect = document.getElementById('driver_select');
    const vehicleSelect = document.getElementById('vehicle_select');
    const voucherCheckboxes = document.querySelectorAll('input[name="voucher_ids[]"]');
    const voucherCountLabel = document.getElementById('voucherSelectedCount');
    const mergeSelect = document.getElementById('merge_select');

    function setRequiredFields(selected) {
        driverSelect.required = false;
        vehicleSelect.required = false;
        mergeSelect.required = false;

        if (selected === 'company_driver') {
            driverSelect.required = true;
            vehicleSelect.required = true;
        } else if (selected === 'merge') {
            mergeSelect.required = true;
        }
    }

    function toggleFields() {
        const selected = document.querySelector('input[name="transport_type"]:checked')?.value;
        
        companyFields.classList.add('hidden');
        voucherFields.classList.add('hidden');
        rentalFields.classList.add('hidden');
        mergeFields.classList.add('hidden');

        if (selected === 'company_driver') {
            companyFields.classList.remove('hidden');
        } else if (selected === 'voucher') {
            voucherFields.classList.remove('hidden');
        } else if (selected === 'rental') {
            rentalFields.classList.remove('hidden');
        } else if (selected === 'merge') {
            mergeFields.classList.remove('hidden');
        }
        
        setRequiredFields(selected);
    }

    transportRadios.forEach(radio => {
        radio.addEventListener('change', toggleFields);
    });

    // Jalankan saat load
    toggleFields();

    // ========== HITUNG VOUCHER TERPILIH ==========
    function updateVoucherCount() {
        if (!voucherCountLabel) return;
        const count = Array.from(voucherCheckboxes).filter(cb => cb.checked).length;
        voucherCountLabel.textContent = count;
    }

    voucherCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateVoucherCount);
    });

    // Hitung saat halaman pertama kali dibuka (kalau ada voucher yang sudah tercentang dari data lama)
    updateVoucherCount();

    // Validasi: kalau transport_type = voucher, minimal 1 voucher harus dicentang
    document.getElementById('processForm').addEventListener('submit', function (e) {
        const selected = document.querySelector('input[name="transport_type"]:checked')?.value;
        if (selected === 'voucher') {
            const anyChecked = Array.from(voucherCheckboxes).some(cb => cb.checked);
            if (!anyChecked) {
                e.preventDefault();
                alert('Pilih minimal 1 voucher.');
            }
        }
    });

    // ========== MODAL FORWARD ==========
    function openForwardModal() {
        document.getElementById('forwardModal').classList.remove('hidden');
        document.getElementById('forwardModal').style.display = 'flex';
    }

    function closeForwardModal() {
        document.getElementById('forwardModal').classList.add('hidden');
        document.getElementById('forwardModal').style.display = 'none';
    }

    // Tutup modal jika klik di luar
    document.getElementById('forwardModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeForwardModal();
        }
    });
</script>
@endsection