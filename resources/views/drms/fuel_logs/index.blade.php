@extends('layouts.app_car_sidebar')
@section('title', 'Log Pengisian')

@section('content')
<div class="container mx-auto max-w-full px-4 py-6">
    {{-- Header --}}
    <div class="flex flex-wrap justify-between items-center mb-6 gap-2">
        <h1 class="text-xl sm:text-2xl font-bold">⛽ Log Pengisian</h1>
        <div class="flex gap-2 w-full sm:w-auto">
            <a href="{{ route('drms.fuel-logs.analytics') }}" class="flex-1 sm:flex-none text-center bg-purple-600 text-white px-4 py-2 rounded-lg">📊 Analisis</a>
            <a href="{{ route(config('ocr.driver_default', true) ? 'drms.ocr_fuel_logs.create' : 'drms.fuel-logs.create') }}" class="flex-1 sm:flex-none text-center bg-blue-600 text-white px-4 py-2 rounded-lg">+ Tambah</a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">{{ session('error') }}</div>
    @endif

    @if(($draftCount ?? 0) > 0)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded mb-4 flex flex-wrap items-center justify-between gap-2">
            <span>📝 Ada <strong>{{ $draftCount }}</strong> draft pengisian yang belum dilengkapi (terkunci {{ \App\Models\Drms\FuelLog::DRAFT_TTL_HOURS }} jam setelah dibuat){{ ($lockedDraftCount ?? 0) > 0 ? ', ' . $lockedDraftCount . ' di antaranya sudah terkunci' : '' }}.</span>
            <a href="{{ route('drms.fuel-logs.index', ['status' => 'draft', 'year' => 'all']) }}" class="text-sm font-semibold underline">Lihat draft</a>
        </div>
    @endif

    {{-- FILTER --}}
    <div class="bg-white rounded-lg shadow p-4 mb-6 border">
        <form method="GET" action="{{ route('drms.fuel-logs.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">🏢 Business Unit</label>
                @if(auth()->user()->isDrmsSuperAdmin())
                    <select name="business_unit_id" id="bu_filter" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua BU</option>
                        @foreach($businessUnits as $bu)
                            <option value="{{ $bu->id_bisnis_unit }}" {{ (string) $filterBusinessUnitId === (string) $bu->id_bisnis_unit ? 'selected' : '' }}>
                                {{ $bu->nama_bisnis_unit }}
                            </option>
                        @endforeach
                    </select>
                @else
                    {{-- User biasa: terkunci ke BU sendiri --}}
                    <select id="bu_filter" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-gray-100 text-gray-600" disabled>
                        @foreach($businessUnits as $bu)
                            <option selected>{{ $bu->nama_bisnis_unit }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="relative">
                <label class="block text-xs font-medium text-gray-600 mb-1">🚗 Kendaraan</label>
                @php
                    $selectedVehicle = request('vehicle_id') ? $vehicles->firstWhere('id', (int) request('vehicle_id')) : null;
                    $selectedVehicleLabel = $selectedVehicle ? $selectedVehicle->plate_number . ' - ' . $selectedVehicle->type : '';
                @endphp
                <input type="text" id="vehicle_search" autocomplete="off"
                       placeholder="Ketik plat nomor / tipe..."
                       value="{{ $selectedVehicleLabel }}"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                <input type="hidden" name="vehicle_id" id="vehicle_id" value="{{ request('vehicle_id') }}">
                <div id="vehicle_suggestions"
                     class="hidden absolute z-20 mt-1 w-full bg-white border rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">📌 Status</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="verified" {{ request('status') == 'verified' ? 'selected' : '' }}>✅ Terverifikasi</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>⏳ Pending</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>📝 Draft</option>
                    @if($bisaVerifikasi)
                        <option value="perlu_dicek" {{ request('status') == 'perlu_dicek' ? 'selected' : '' }}>⚠️ Perlu dicek</option>
                    @endif
                </select>
            </div>
            <x-drms.filter-periode :year="$year" :month="$month" />
            <div class="flex gap-2 items-end md:col-span-2 lg:col-span-1">
                <button type="submit" class="flex-1 lg:flex-none bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
                    🔍 Filter
                </button>
                @if(request()->anyFilled(['business_unit_id', 'vehicle_id', 'status']))
                    <a href="{{ route('drms.fuel-logs.index') }}" class="flex-1 lg:flex-none text-center bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Quick Stats --}}
    {{-- PENTING: total, verified, pending, dan total pengisian di bawah ini dihitung di
         controller dari QUERY PENUH (sesuai filter yang aktif), BUKAN dari $logs
         (yang cuma berisi 20 data di halaman yang sedang tampil). --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 md:gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-3 md:p-4 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 uppercase">Total Log</p>
            <p class="text-xl md:text-2xl font-bold">{{ $totalLogs }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-3 md:p-4 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 uppercase">Terverifikasi</p>
            <p class="text-xl md:text-2xl font-bold text-green-600">{{ $verifiedCount }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-3 md:p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-gray-500 uppercase">Pending</p>
            <p class="text-xl md:text-2xl font-bold text-yellow-600">{{ $pendingCount }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-3 md:p-4 border-l-4 border-purple-500">
            <p class="text-xs text-gray-500 uppercase">Total BBM (Liter)</p>
            <p class="text-xl md:text-2xl font-bold text-purple-600">{{ number_format($totalLiters, 2, ',', '.') }} L</p>
            <p class="text-xs text-gray-500">Rp {{ number_format($totalCostBbm, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-3 md:p-4 border-l-4 border-indigo-500 col-span-2 md:col-span-1">
            <p class="text-xs text-gray-500 uppercase">Total Listrik (kWh)</p>
            <p class="text-xl md:text-2xl font-bold text-indigo-600">{{ number_format($totalKwh, 2, ',', '.') }} kWh</p>
            <p class="text-xs text-gray-500">Rp {{ number_format($totalCostListrik, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-lg shadow overflow-hidden">
        {{-- DESKTOP / TABLET: TABEL --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kendaraan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Driver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Odometer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Liter / kWh</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($logs as $log)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <span class="font-medium">{{ $log->vehicle->plate_number }}</span>
                            <span class="text-sm text-gray-600 block">{{ $log->vehicle->type }}</span>
                        </td>
                        <td class="px-6 py-4">
                            {{ $log->filling_date->format('d M Y') }}
                            <span class="text-xs text-gray-500 block">{{ $log->submitted_at ? 'Submit ' . $log->submitted_at->format('d M Y H:i') : ($log->is_draft ? 'Belum disubmit' : '') }}</span>
                        </td>
                        <td class="px-6 py-4">{{ $log->driver->name ?? '-' }}</td>
                        <td class="px-6 py-4">{{ number_format($log->odometer_start, 0, ',', '.') }} km</td>
                        <td class="px-6 py-4">
                            @if($log->fuel_liters !== null)
                                {{ number_format($log->fuel_liters, 2, ',', '.') }}
                                {{ $log->vehicle->fuel_type == 'Listrik' ? 'kWh' : 'Liter' }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-6 py-4 font-semibold">{{ $log->total_cost !== null ? 'Rp ' . number_format($log->total_cost, 0, ',', '.') : '-' }}</td>
                        <td class="px-6 py-4">
                            @if($log->is_draft)
                                @if($log->isDraftLocked())
                                    <span class="px-2 py-1 rounded-full text-xs bg-gray-200 text-gray-700">🔒 Draft terkunci</span>
                                @else
                                    <span class="px-2 py-1 rounded-full text-xs bg-amber-100 text-amber-800">📝 Draft</span>
                                    <p class="mt-1 text-[11px] text-red-600">Terkunci {{ $log->draft_locks_at?->format('d/m H:i') }}</p>
                                @endif
                            @elseif($log->is_verified)
                                <span class="px-2 py-1 rounded-full text-xs bg-green-100 text-green-800">✅ Terverifikasi</span>
                            @else
                                <span class="px-2 py-1 rounded-full text-xs bg-yellow-100 text-yellow-800">⏳ Pending</span>
                            @endif
                            @include('drms.fuel_logs._struk_sama')
                            @include('drms.fuel_logs._angka_tidak_wajar')
                        </td>
                        <td class="px-6 py-4 space-x-2 whitespace-nowrap">
                            <a href="{{ route('drms.fuel-logs.show', ['fuel_log' => $log->id, 'back' => request()->fullUrl()]) }}" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</a>
                            @if(!$log->is_draft && !$log->is_verified && $log->verifiableBy(auth()->user()))
                                <form action="{{ route('drms.fuel-logs.verify', $log->id) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-green-600 hover:bg-green-700 text-white border border-transparent">Verifikasi</button>
                                </form>
                            @endif
                            @if($log->hasActiveUnlock())
                                <span class="text-xs text-purple-700" title="Akses edit darurat dibuka superadmin">🔓 s/d {{ $log->edit_unlocked_until->format('d/m H:i') }}</span>
                            @endif
                            @if(auth()->user()->isDrmsSuperAdmin() && (!$log->is_draft || $log->isDraftLocked() || $log->hasActiveUnlock()))
                                @if($log->hasActiveUnlock())
                                    <form action="{{ route('drms.fuel-logs.lock-edit', $log->id) }}" method="POST" class="inline" onsubmit="return confirm('Tutup kembali akses edit log ini?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Tutup Akses</button>
                                    </form>
                                @else
                                    <form action="{{ route('drms.fuel-logs.unlock-edit', $log->id) }}" method="POST" class="inline" onsubmit="return askUnlockReason(this)">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="reason">
                                        <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Buka Akses</button>
                                    </form>
                                @endif
                            @endif
                            @if($log->isDraftLocked())
                                <span class="text-gray-400 text-sm cursor-not-allowed" title="Draft lebih dari {{ \App\Models\Drms\FuelLog::DRAFT_TTL_HOURS }} jam, terkunci">🔒 Terkunci</span>
                            @elseif($log->canBeEditedBy(auth()->user()))
                                <a href="{{ route('drms.fuel-logs.edit', $log->id) }}" class="{{ $log->is_draft ? 'text-amber-600 hover:text-amber-800 font-semibold' : 'text-green-600 hover:text-green-800' }} text-sm">{{ $log->is_draft ? 'Lengkapi' : 'Edit' }}</a>
                            @endif
                            @if($log->canBeDeletedBy(auth()->user()))
                                <form action="{{ route('drms.fuel-logs.destroy', $log->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center text-gray-500">
                            <div class="text-4xl mb-2">⛽</div>
                            <p>Belum ada log.</p>
                            @if(request()->anyFilled(['business_unit_id', 'vehicle_id', 'status']))
                                <p class="text-sm mt-1">Coba ubah filter pencarian.</p>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- HP: KARTU PER LOG (tanpa geser samping) --}}
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($logs as $log)
            <div class="p-4 space-y-2 break-words min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-gray-800">{{ $log->vehicle->plate_number }}</p>
                        <p class="text-xs text-gray-500">{{ $log->vehicle->type }}</p>
                    </div>
                    @if($log->is_draft)
                        @if($log->isDraftLocked())
                            <span class="shrink-0 px-2 py-1 rounded-full text-xs bg-gray-200 text-gray-700">🔒 Terkunci</span>
                        @else
                            <span class="shrink-0 px-2 py-1 rounded-full text-xs bg-amber-100 text-amber-800">📝 Draft<br><span class="text-[10px] text-red-600">Terkunci {{ $log->draft_locks_at?->format('d/m H:i') }}</span></span>
                        @endif
                    @elseif($log->is_verified)
                        <span class="shrink-0 px-2 py-1 rounded-full text-xs bg-green-100 text-green-800">✅ Terverifikasi</span>
                    @else
                        <span class="shrink-0 px-2 py-1 rounded-full text-xs bg-yellow-100 text-yellow-800">⏳ Pending</span>
                    @endif
                </div>
                @include('drms.fuel_logs._struk_sama')
                @include('drms.fuel_logs._angka_tidak_wajar')
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-xs text-gray-600">
                    <span>📅 {{ $log->filling_date->format('d M Y') }}@if($log->submitted_at) <span class="text-gray-500">· Submit {{ $log->submitted_at->format('d M H:i') }}</span>@endif</span>
                    <span>👤 {{ $log->driver->name ?? '-' }}</span>
                </div>
                <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-gray-600">
                    <span>Odometer</span>
                    <span class="text-right">{{ number_format($log->odometer_start, 0, ',', '.') }} km</span>
                    <span>{{ $log->vehicle->fuel_type == 'Listrik' ? 'kWh' : 'Liter' }}</span>
                    <span class="text-right">{{ $log->fuel_liters !== null ? number_format($log->fuel_liters, 2, ',', '.') : '-' }}</span>
                    <span class="font-semibold text-gray-800">Total</span>
                    <span class="text-right font-semibold text-gray-800">{{ $log->total_cost !== null ? 'Rp ' . number_format($log->total_cost, 0, ',', '.') : '-' }}</span>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="{{ route('drms.fuel-logs.show', ['fuel_log' => $log->id, 'back' => request()->fullUrl()]) }}" class="text-center px-3 py-2 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</a>
                    @if($log->hasActiveUnlock())
                        <span class="col-span-2 text-center text-xs text-purple-700">🔓 Akses edit dibuka s/d {{ $log->edit_unlocked_until->format('d/m H:i') }}</span>
                    @endif
                    @if(auth()->user()->isDrmsSuperAdmin() && (!$log->is_draft || $log->isDraftLocked() || $log->hasActiveUnlock()))
                        @if($log->hasActiveUnlock())
                            <form action="{{ route('drms.fuel-logs.lock-edit', $log->id) }}" method="POST" onsubmit="return confirm('Tutup kembali akses edit log ini?')">
                                @csrf @method('PATCH')
                                <button type="submit" class="w-full text-center px-3 py-2 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Tutup Akses</button>
                            </form>
                        @else
                            <form action="{{ route('drms.fuel-logs.unlock-edit', $log->id) }}" method="POST" onsubmit="return askUnlockReason(this)">
                                @csrf @method('PATCH')
                                <input type="hidden" name="reason">
                                <button type="submit" class="w-full text-center px-3 py-2 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Buka Akses</button>
                            </form>
                        @endif
                    @endif
                    @if($log->isDraftLocked())
                        <span class="text-center bg-gray-300 text-gray-600 px-3 py-2 rounded text-xs font-semibold cursor-not-allowed border border-transparent">🔒 Terkunci</span>
                    @elseif($log->canBeEditedBy(auth()->user()))
                        <a href="{{ route('drms.fuel-logs.edit', $log->id) }}" class="text-center {{ $log->is_draft ? 'bg-amber-500 hover:bg-amber-600' : 'bg-green-500 hover:bg-green-600' }} text-white px-3 py-2 rounded text-xs font-semibold border border-transparent">{{ $log->is_draft ? 'Lengkapi' : 'Edit' }}</a>
                    @endif
                    @if(!$log->is_draft && !$log->is_verified && $log->verifiableBy(auth()->user()))
                        <form action="{{ route('drms.fuel-logs.verify', $log->id) }}" method="POST">
                            @csrf @method('PATCH')
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded text-xs font-semibold border border-transparent">Verifikasi</button>
                        </form>
                    @endif
                    @if($log->canBeDeletedBy(auth()->user()))
                        <form action="{{ route('drms.fuel-logs.destroy', $log->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-full px-3 py-2 rounded text-xs font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50">Hapus</button>
                        </form>
                    @endif
                </div>
            </div>
            @empty
            <div class="px-4 py-10 text-center text-gray-500">
                <div class="text-4xl mb-2">⛽</div>
                <p>Belum ada log.</p>
                @if(request()->anyFilled(['business_unit_id', 'vehicle_id', 'status']))
                    <p class="text-sm mt-1">Coba ubah filter pencarian.</p>
                @endif
            </div>
            @endforelse
        </div>

        <div class="px-4 sm:px-6 py-3 border-t">
            {{ $logs->links() }}
        </div>
    </div>
</div>

{{-- Autocomplete pencarian kendaraan untuk filter (tanpa dropdown) --}}
<script>
    const VEHICLES_FILTER_DATA = [
        @foreach($vehicles as $v)
        { id: {{ $v->id }}, bu: {{ (int) $v->business_unit_id }}, label: @json($v->plate_number . ' - ' . $v->type) },
        @endforeach
    ];

    document.addEventListener('DOMContentLoaded', function () {
        const searchInput   = document.getElementById('vehicle_search');
        const hiddenInput   = document.getElementById('vehicle_id');
        const suggestionBox = document.getElementById('vehicle_suggestions');

        function hideSuggestions() {
            suggestionBox.innerHTML = '';
            suggestionBox.classList.add('hidden');
        }

        function renderSuggestions(list) {
            const items = [{ id: '', label: 'Semua Kendaraan' }, ...list];
            suggestionBox.innerHTML = items.map(v => `
                <div class="vehicle-option px-3 py-2 text-sm hover:bg-blue-50 cursor-pointer border-b last:border-b-0"
                     data-id="${v.id}" data-label="${v.label.replace(/"/g, '&quot;')}">
                    ${v.label}
                </div>
            `).join('');
            suggestionBox.classList.remove('hidden');

            suggestionBox.querySelectorAll('.vehicle-option').forEach(function (el) {
                el.addEventListener('click', function () {
                    const id = this.getAttribute('data-id');
                    hiddenInput.value = id;
                    searchInput.value = id ? this.getAttribute('data-label') : '';
                    // Pilih Kendaraan -> Business Unit ikut ter-set otomatis.
                    if (id && buSelect && !buSelect.disabled) {
                        const v = VEHICLES_FILTER_DATA.find(x => String(x.id) === String(id));
                        if (v) buSelect.value = String(v.bu);
                    }
                    hideSuggestions();
                });
            });
        }

        const buSelect = document.getElementById('bu_filter');

        // Cocokkan per kata (plat + merek, urutan bebas); plat juga cocok tanpa spasi.
        function matchesTerm(label, q) {
            const l = label.toLowerCase();
            const compact = l.replace(/\s+/g, '');
            return q.split(/\s+/).filter(Boolean).every(t => l.includes(t) || compact.includes(t));
        }

        function search(term) {
            const q = term.trim().toLowerCase();
            const buVal = (buSelect && !buSelect.disabled) ? buSelect.value : '';
            return VEHICLES_FILTER_DATA.filter(v =>
                (!buVal || String(v.bu) === String(buVal)) && (!q || matchesTerm(v.label, q))
            );
        }

        // Ganti Business Unit -> kosongkan pilihan kendaraan yang bukan milik BU tsb.
        if (buSelect && !buSelect.disabled) {
            buSelect.addEventListener('change', function () {
                const cur = VEHICLES_FILTER_DATA.find(v => String(v.id) === String(hiddenInput.value));
                if (cur && this.value && String(cur.bu) !== String(this.value)) {
                    hiddenInput.value = '';
                    searchInput.value = '';
                }
            });
        }

        searchInput.addEventListener('input', function () {
            hiddenInput.value = '';
            renderSuggestions(search(this.value));
        });

        searchInput.addEventListener('focus', function () {
            renderSuggestions(search(this.value));
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !suggestionBox.contains(e.target)) {
                hideSuggestions();
            }
        });
    });
</script>
<script>
    // Superadmin: minta alasan sebelum membuka akses edit darurat (wajib, dicatat di log).
    function askUnlockReason(form) {
        const reason = prompt('Alasan buka akses edit darurat (wajib, min. 5 karakter):');
        if (reason === null || reason.trim().length < 5) {
            alert('Alasan wajib diisi (min. 5 karakter). Akses tidak dibuka.');
            return false;
        }
        form.querySelector('input[name="reason"]').value = reason.trim();
        return true;
    }
</script>
@endsection