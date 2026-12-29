@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Approval Admin')

@section('content')
@include('partials.drawer')
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="{ setuju: null, tolak: null, detail: null, kirim: false }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">Approval Admin</h2>
            @if($akses->areaKelola === [])
                <p class="text-xs text-gray-500 mt-1">Superadmin GA hanya memantau. Permintaan diproses admin area atau superadmin bisnis unit.</p>
            @endif
        </div>
        <x-tombol-filter :nama="['search','pemohon','id_area_kerja','dari','sampai']" />
    </div>
    @include('supplies-bu._pesan')

    @php
        $tabs = [];
        foreach (\App\Models\SuppliesBu\Permintaan::STATUS as $st => $label) {
            $tabs[$st] = ['label' => $label, 'count' => (int) ($counts[$st] ?? 0),
                'href' => route('supplies-bu.approval.admin.index', array_merge(request()->except(['status', 'page']), ['status' => $st]))];
        }
    @endphp
    <x-tab-status :tabs="$tabs" :active="$status" />

    <div id="filterSection" class="bg-white border rounded-xl p-3 sm:p-4 {{ request()->hasAny(['search', 'pemohon', 'id_area_kerja', 'dari', 'sampai']) ? '' : 'hidden' }}">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <input type="hidden" name="status" value="{{ $status }}">
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Cari Barang</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama / kode barang" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Nama Pemohon</label>
                <input type="text" name="pemohon" value="{{ request('pemohon') }}" placeholder="Cari nama pemohon" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Area Kerja</label>
                <select name="id_area_kerja" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Area</option>
                    @foreach($areas as $a)
                        <option value="{{ $a->id_area_kerja }}" @selected(request('id_area_kerja') == $a->id_area_kerja)>{{ $a->nama_area }} ({{ $a->bisnisUnit->nama_bisnis_unit ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" placeholder="" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" placeholder="" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="lg:col-span-3 flex flex-col sm:flex-row gap-2 justify-end">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Terapkan</button>
                <a href="{{ route('supplies-bu.approval.admin.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white border rounded-xl overflow-x-auto">
        <table data-server class="w-full text-sm min-w-[768px]">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    @foreach(['nomor' => 'No.', 'tanggal' => 'Tanggal', 'pemohon' => 'Pemohon', 'area' => 'Area', 'barang' => 'Barang', 'jumlah' => 'Jumlah'] as $k => $judul)
                        <th data-sort="{{ $k }}" class="px-4 py-3 text-left">{{ $judul }}</th>
                    @endforeach
                    <th class="px-4 py-3 text-left">Stok Area</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($permintaan as $item)
                @php
                    $sisa  = $stok[$item->id_barang . '-' . $item->id_area_kerja] ?? 0;
                    $milik = $item->id_user_pemohon == auth()->id();
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->no_tampil }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3">{{ $item->pemohon->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->areaKerja->nama_area ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->barang->nama_barang ?? '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ (float) $item->jumlah }} {{ $item->barang->satuan ?? '' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap {{ $sisa < $item->jumlah && $item->status === 'pending_admin' ? 'text-red-600 font-semibold' : '' }}">{{ $sisa }}</td>
                    <td class="px-4 py-3">@include('supplies-bu._status')</td>
                    <td class="px-4 py-3">
                        @include('supplies-bu.approval._aksi', ['boleh' => $item->status === 'pending_admin' && ! $milik && $akses->kelolaArea($item->id_area_kerja)])
                        @if($item->status === 'pending_admin' && $milik)
                            <p class="text-xs text-gray-500 mt-1">Permintaan sendiri, diproses admin lain</p>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="py-10 text-center text-gray-500">Tidak ada permintaan</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($permintaan->hasPages())<div class="mt-4">{{ $permintaan->links() }}</div>@endif

    @include('supplies-bu.approval._putusan', ['url' => url('supplies-bu/approval/admin'), 'catatan' => true])
    @include('supplies-bu._detail')
</div>
@push('scripts')
<script>
document.getElementById('toggleFilterBtn')?.addEventListener('click', () => document.getElementById('filterSection').classList.toggle('hidden'));
</script>
@endpush
@endsection
