@extends('layouts.app_car_sidebar')
@section('title', 'Daftar Voucher')

@section('content')
@php
    // Filter yang sedang berlaku: [teks, parameter URL yang dibuang bila dihapus (null = periode bawaan)]
    $namaBu = fn ($id) => optional(collect($businessUnits)->firstWhere('id_bisnis_unit', $id))->nama_bisnis_unit;
    $periodeBawaan = $year === now()->year && $month === now()->month;
    $filterAktif = array_filter([
        [$year === null ? 'Semua periode' : 'Expired ' . ($month ? \Carbon\Carbon::create($year, $month, 1)->locale('id')->translatedFormat('F Y') : $year), $periodeBawaan ? null : ['year', 'month']],
        ['BU ' . $namaBu(request('business_unit_id')), auth()->user()->isDrmsSuperAdmin() && request()->filled('business_unit_id') ? ['business_unit_id'] : []],
        ['Area ' . request('area'), request()->filled('area') && !($isAreaLocked ?? false) ? ['area'] : []],
        ['Dibebankan ke ' . $namaBu(request('input_business_unit_id')), ($isSpecialBu ?? false) && request()->filled('input_business_unit_id') ? ['input_business_unit_id'] : []],
        ['Status ' . ucfirst((string) request('status')), request()->filled('status') ? ['status'] : []],
        ['Tipe ' . (request('type') === 'taxi' ? 'Bluebird' : ucfirst((string) request('type'))), request()->filled('type') ? ['type'] : []],
        ['Kode "' . request('search') . '"', request()->filled('search') ? ['search'] : []],
    ], fn ($f) => $f[1] !== []);
    $jumlahFilter = count(array_filter($filterAktif, fn ($f) => $f[1]));
    $kolom = 'mt-1 w-full border rounded-lg px-3 py-2 text-sm';
@endphp
<div class="space-y-6 text-sm text-gray-800 font-sans">
    {{-- HEADER (susunan sama dengan halaman DRMS lain; tombol Filter paling kanan) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h1 class="text-2xl font-bold text-gray-800">Daftar Voucher</h1>
        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
            <a href="{{ route('drms.vouchers.upload.form') }}" class="flex-1 sm:flex-none px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700 transition text-center">Upload Voucher</a>
            <a href="{{ route('drms.vouchers.create') }}" class="flex-1 sm:flex-none px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition text-center">+ Tambah Voucher</a>
            <x-tombol-filter :aktif="$jumlahFilter" class="w-full sm:w-auto" />
        </div>
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif
    @if(session('upload_errors') && count(session('upload_errors')))
        <div class="bg-yellow-50 border border-yellow-300 text-yellow-800 px-4 py-3 rounded-lg text-sm">
            <p class="font-semibold mb-1">Baris yang dilewati saat upload:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach(session('upload_errors') as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FILTER AKTIF: selalu tampil walau panel filter tertutup, supaya user tahu data sedang disaring apa --}}
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-gray-600">Sedang difilter:</span>
        @foreach($filterAktif as [$teks, $hapus])
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                {{ $teks }}
                @if($hapus)
                    <a href="{{ route('drms.vouchers.index', request()->except(array_merge($hapus, ['page']))) }}" class="px-1 text-blue-600 hover:underline" title="Hapus filter ini" aria-label="Hapus filter {{ $teks }}">✕</a>
                @endif
            </span>
        @endforeach
        @if($jumlahFilter > 0)
            <a href="{{ route('drms.vouchers.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Reset semua</a>
        @endif
    </div>

    {{-- PANEL FILTER: tertutup saat halaman dibuka, dibuka lewat tombol Filter di atas --}}
    <div id="filterSection" class="bg-white border rounded-xl p-4 hidden">
        <form method="GET" action="{{ route('drms.vouchers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="text-sm font-medium text-gray-600" for="cari_voucher">Search</label>
                <input type="text" id="cari_voucher" name="search" value="{{ request('search') }}" placeholder="Cari kode voucher" class="{{ $kolom }}">
            </div>
            @if(auth()->user()->isDrmsSuperAdmin())
            <div>
                <label class="text-sm font-medium text-gray-600">Business Unit</label>
                <select name="business_unit_id" aria-label="Business Unit" class="{{ $kolom }}">
                    <option value="">Semua BU</option>
                    @foreach($businessUnits as $bu)
                        <option value="{{ $bu->id_bisnis_unit }}" {{ request('business_unit_id') == $bu->id_bisnis_unit ? 'selected' : '' }}>
                            {{ $bu->nama_bisnis_unit }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            @if(!($isAreaLocked ?? false) && ($areaFilterOptions ?? collect())->isNotEmpty())
            <div>
                <label class="text-sm font-medium text-gray-600">Area</label>
                <select name="area" aria-label="Area" class="{{ $kolom }}">
                    <option value="">Semua Area</option>
                    @foreach($areaFilterOptions as $a)
                        <option value="{{ $a }}" {{ request('area') === $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            @if($isSpecialBu ?? false)
            <div>
                <label class="text-sm font-medium text-gray-600">Dibebankan ke BU</label>
                <select name="input_business_unit_id" aria-label="Dibebankan ke BU" class="{{ $kolom }}">
                    <option value="">Semua</option>
                    @foreach($businessUnits as $bu)
                        <option value="{{ $bu->id_bisnis_unit }}" {{ request('input_business_unit_id') == $bu->id_bisnis_unit ? 'selected' : '' }}>
                            {{ $bu->nama_bisnis_unit }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="text-sm font-medium text-gray-600">Status</label>
                <select name="status" aria-label="Status" class="{{ $kolom }}">
                    <option value="">Semua</option>
                    <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>Available</option>
                    <option value="used" {{ request('status') == 'used' ? 'selected' : '' }}>Used</option>
                </select>
            </div>
            <div>
                <label class="text-sm font-medium text-gray-600">Tipe</label>
                <select name="type" aria-label="Tipe" class="{{ $kolom }}">
                    <option value="">Semua</option>
                    <option value="grab" {{ request('type') == 'grab' ? 'selected' : '' }}>Grab</option>
                    <option value="gojek" {{ request('type') == 'gojek' ? 'selected' : '' }}>Gojek</option>
                    <option value="taxi" {{ request('type') == 'taxi' ? 'selected' : '' }}>Bluebird</option>
                </select>
            </div>
            <x-drms.filter-periode :year="$year" :month="$month" :years-ahead="1" ikon="" label-class="text-sm font-medium text-gray-600" :select-class="$kolom" />
            <div class="sm:col-span-2 lg:col-span-4 flex flex-col sm:flex-row gap-2 justify-end">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Apply</button>
                <a href="{{ route('drms.vouchers.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center">Reset</a>
            </div>
        </form>
    </div>
    {{-- Dropdown yang bisa dicari (Tom Select, sama dengan form servis). Bila CDN gagal dimuat, dropdown biasa tetap jalan. --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tom-select/2.3.1/css/tom-select.min.css">
    <style>
        #filterSection .ts-wrapper{ padding:0; border:0; margin-top:.25rem; }
        #filterSection .ts-control{ border:1px solid #e5e7eb; border-radius:.5rem; padding:.5rem .75rem; font-size:.875rem; line-height:1.25rem; box-shadow:none; }
        #filterSection .ts-wrapper.focus .ts-control{ border-color:#3b82f6; }
        #filterSection .ts-control::after{ content:''; position:absolute; right:.9rem; top:50%; width:.45rem; height:.45rem; margin-top:-.35rem; border:solid #6b7280; border-width:0 2px 2px 0; transform:rotate(45deg); }
        #filterSection .ts-dropdown{ border-radius:.5rem; font-size:.875rem; z-index:30; }
        #filterSection .ts-dropdown .dropdown-input{ padding:.5rem .75rem; border-bottom:1px solid #e5e7eb; }
        #filterSection .ts-dropdown .option{ padding:.5rem .75rem; }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tom-select/2.3.1/js/tom-select.complete.min.js"></script>
    <script>
    (function () {
        var panel = document.getElementById('filterSection');
        document.getElementById('toggleFilterBtn').addEventListener('click', function () { panel.classList.toggle('hidden'); });
        if (typeof TomSelect === 'undefined') return;

        panel.querySelectorAll('select').forEach(function (s) {
            new TomSelect(s, {
                allowEmptyOption: true, maxOptions: null, plugins: ['dropdown_input'], searchField: ['text'],
                sortField: [{ field: '$order' }],
                render: { no_results: function () { return '<div class="no-results">Tidak ditemukan</div>'; } },
                onInitialize: function () { this.control_input.placeholder = 'Ketik untuk mencari...'; }
            });
        });
        // Semua Tahun -> Bulan dikunci oleh komponen filter-periode; tampilan Tom Select ikut disamakan
        var tahun = panel.querySelector('select[name="year"]'), bulan = panel.querySelector('select[name="month"]');
        function samakan() { bulan.tomselect.sync(); bulan.disabled ? bulan.tomselect.disable() : bulan.tomselect.enable(); }
        tahun.addEventListener('change', samakan);
        samakan();
    })();
    </script>

    {{-- QUICK STATS --}}
    @php
        $total = $vouchers->total();
        $available = $jumlahStatus['available'] ?? 0;
        $used = $jumlahStatus['used'] ?? 0;

        // Info pemakaian dihitung SEKALI per voucher (dipakai tabel desktop dan kartu HP).
        $usages = $vouchers->mapWithKeys(fn ($v) => [$v->id => $v->usage_info]);

        $typeClass = function ($type) {
            if ($type == 'grab') return 'bg-green-100 text-green-800';
            if ($type == 'gojek') return 'bg-blue-100 text-blue-800';
            return 'bg-yellow-100 text-yellow-800';
        };
        $showForeignBadge = fn ($v) => !auth()->user()->isDrmsSuperAdmin() && ($businessUnitId ?? null) && $v->business_unit_id != $businessUnitId;
    @endphp
    <div class="grid grid-cols-3 gap-2 sm:gap-4">
        <div class="bg-white p-3 sm:p-4 rounded-xl shadow-sm border-l-4 border-blue-500">
            <p class="text-[10px] sm:text-xs text-gray-500 uppercase">Total Voucher</p>
            <p class="text-xl sm:text-2xl font-bold">{{ $total }}</p>
        </div>
        <div class="bg-white p-3 sm:p-4 rounded-xl shadow-sm border-l-4 border-green-500">
            <p class="text-[10px] sm:text-xs text-gray-500 uppercase">Available</p>
            <p class="text-xl sm:text-2xl font-bold text-green-600">{{ $available }}</p>
        </div>
        <div class="bg-white p-3 sm:p-4 rounded-xl shadow-sm border-l-4 border-gray-500">
            <p class="text-[10px] sm:text-xs text-gray-500 uppercase">Used</p>
            <p class="text-xl sm:text-2xl font-bold text-gray-600">{{ $used }}</p>
        </div>
    </div>

    <div class="bg-white border rounded-xl overflow-hidden">
        {{-- DESKTOP / TABLET: TABEL --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        {{-- Kolom Nominal disembunyikan sesuai permintaan --}}
                        <th class="px-4 py-3 text-left">Tipe</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Business Unit</th>
                        <th class="px-4 py-3 text-left">Area</th>
                        <th class="px-4 py-3 text-left">Expired</th>
                        <th class="px-4 py-3 text-left">Digunakan Oleh</th>
                        <th class="px-4 py-3 text-left">Diberikan Pada</th>
                        @if($isSpecialBu ?? false)
                        <th class="px-4 py-3 text-left">Dibebankan ke BU</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($vouchers as $v)
                    @php $usage = $usages[$v->id] ?? null; @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-mono text-sm">{{ $v->code }}</td>
                        {{-- Kolom Nominal disembunyikan sesuai permintaan --}}
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs {{ $typeClass($v->type) }}">
                                {{ ucfirst($v->type) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if($v->status == 'available')
                                <span class="px-2 py-1 rounded-full text-xs font-semibold whitespace-nowrap bg-green-100 text-green-800">Available</span>
                            @else
                                <span class="px-2 py-1 rounded-full text-xs font-semibold whitespace-nowrap bg-gray-100 text-gray-800">Used</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            {{ $v->businessUnit->nama_bisnis_unit ?? $v->business_unit_id ?? '-' }}
                            @if($showForeignBadge($v))
                                <span class="block mt-0.5 px-2 py-0.5 bg-indigo-100 text-indigo-700 rounded-full text-xs font-medium w-fit" title="Voucher ini milik Business Unit lain, ditampilkan karena dipakai oleh user dari BU Anda (mis. request yang di-forward)">
                                    🔗 Dipakai user BU Anda
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $v->area ?: '-' }}</td>
                        <td class="px-4 py-3">
                            @if($v->expired_at)
                                <span class="text-sm {{ $v->is_expired ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                    {{ $v->expired_at->format('d M Y') }}
                                </span>
                                @if($v->is_expired)
                                    <span class="block text-xs text-red-500">⚠️ Kadaluarsa</span>
                                @endif
                            @else
                                <span class="text-gray-400 text-sm">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($usage)
                                <span class="text-sm text-gray-700">{{ $usage['requester_name'] }}</span>
                            @else
                                <span class="text-gray-400 text-sm">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($usage && $usage['given_at'])
                                <span class="text-sm text-gray-700">{{ $usage['given_at']->format('d M Y H:i') }}</span>
                            @else
                                <span class="text-gray-400 text-sm">-</span>
                            @endif
                        </td>
                        @if($isSpecialBu ?? false)
                        <td class="px-4 py-3">{{ $v->inputBusinessUnit->nama_bisnis_unit ?? '-' }}</td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ ($isSpecialBu ?? false) ? 9 : 8 }}" class="px-6 py-10 text-center text-gray-500">
                            <div class="text-4xl mb-2">🎫</div>
                            <p>Belum ada voucher.</p>
                            @if(request()->anyFilled(['search', 'status', 'type', 'business_unit_id', 'area', 'input_business_unit_id']))
                                <p class="text-sm mt-1">Coba ubah filter pencarian.</p>
                            @endif
                            <a href="{{ route('drms.vouchers.create') }}" class="mt-2 inline-block text-blue-600 hover:underline">+ Tambah Voucher</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- HP: KARTU PER VOUCHER (tanpa geser samping) --}}
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($vouchers as $v)
            @php $usage = $usages[$v->id] ?? null; @endphp
            <div class="p-4 space-y-2 break-words min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <span class="font-mono text-sm font-semibold text-gray-800 break-all">{{ $v->code }}</span>
                    <span class="shrink-0 px-2 py-1 rounded-full text-xs {{ $v->status == 'available' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                        {{ $v->status == 'available' ? 'Available' : 'Used' }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2 py-1 rounded-full {{ $typeClass($v->type) }}">{{ ucfirst($v->type) }}</span>
                    @if($v->area)
                        <span class="text-gray-600">📍 {{ $v->area }}</span>
                    @endif
                </div>
                <div class="text-xs text-gray-600">
                    🏢 {{ $v->businessUnit->nama_bisnis_unit ?? $v->business_unit_id ?? '-' }}
                    @if($showForeignBadge($v))
                        <span class="inline-block ml-1 px-2 py-0.5 bg-indigo-100 text-indigo-700 rounded-full text-xs font-medium" title="Voucher ini milik Business Unit lain, ditampilkan karena dipakai oleh user dari BU Anda (mis. request yang di-forward)">
                            🔗 Dipakai user BU Anda
                        </span>
                    @endif
                </div>
                @if($isSpecialBu ?? false)
                    <div class="text-xs text-gray-600">💼 Dibebankan ke: {{ $v->inputBusinessUnit->nama_bisnis_unit ?? '-' }}</div>
                @endif
                <div class="text-xs">
                    ⏳ Expired:
                    @if($v->expired_at)
                        <span class="{{ $v->is_expired ? 'text-red-600 font-semibold' : 'text-gray-700' }}">{{ $v->expired_at->format('d M Y') }}</span>
                        @if($v->is_expired)
                            <span class="text-red-500">⚠️ Kadaluarsa</span>
                        @endif
                    @else
                        <span class="text-gray-400">-</span>
                    @endif
                </div>
                @if($usage)
                    <div class="text-xs text-gray-700">
                        👤 {{ $usage['requester_name'] }}
                        @if($usage['given_at'])
                            <span class="text-gray-500">&middot; {{ $usage['given_at']->format('d M Y H:i') }}</span>
                        @endif
                    </div>
                @endif
            </div>
            @empty
            <div class="px-4 py-10 text-center text-gray-500">
                <div class="text-4xl mb-2">🎫</div>
                <p>Belum ada voucher.</p>
                @if(request()->anyFilled(['search', 'status', 'type', 'business_unit_id', 'area', 'input_business_unit_id']))
                    <p class="text-sm mt-1">Coba ubah filter pencarian.</p>
                @endif
                <a href="{{ route('drms.vouchers.create') }}" class="mt-2 inline-block text-blue-600 hover:underline">+ Tambah Voucher</a>
            </div>
            @endforelse
        </div>

        @if($vouchers->hasPages())
        <div class="px-4 sm:px-6 py-3 border-t">
            {{ $vouchers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection