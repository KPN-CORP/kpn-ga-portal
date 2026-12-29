@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Stok')

@section('content')
<div class="space-y-6 text-sm text-gray-800 font-sans">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h2 class="text-xl font-semibold text-gray-800">Stok</h2>
        @if($akses->areaKelola)
        <div class="flex gap-2">
            <a href="{{ route('supplies-bu.stok.form', 'awal') }}" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700"><i class="fas fa-plus mr-1"></i> Stok Awal</a>
            <a href="{{ route('supplies-bu.stok.form', 'masuk') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700"><i class="fas fa-arrow-down mr-1"></i> Barang Masuk</a>
        </div>
        @endif
    </div>
    @include('supplies-bu._pesan')

    <div class="bg-white border rounded-xl p-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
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
                <label class="text-xs sm:text-sm font-medium text-gray-600">Barang</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari barang" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <label class="flex items-end gap-2 text-sm text-gray-600 pb-2">
                <input type="checkbox" name="menipis" value="1" @checked(request()->boolean('menipis')) class="rounded border-gray-300"> Hanya yang menipis
            </label>
            <div class="flex items-end gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Filter</button>
                <a href="{{ route('supplies-bu.stok.index') }}" class="px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white border rounded-xl overflow-x-auto">
        <table data-server class="w-full text-sm min-w-[768px]">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th data-sort="area" class="px-4 py-3 text-left">Area</th>
                    <th data-sort="kode" class="px-4 py-3 text-left">Kode Barang</th>
                    <th data-sort="nama" class="px-4 py-3 text-left">Nama Barang</th>
                    <th data-sort="jumlah" class="px-4 py-3 text-left">Jumlah</th>
                    <th class="px-4 py-3 text-left">Satuan</th>
                    <th data-sort="minimum" class="px-4 py-3 text-left">Stok Minimum</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th data-sort="update" class="px-4 py-3 text-left">Update Terakhir</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($stok as $s)
                <tr class="hover:bg-gray-50" x-data="{ edit: false }">
                    <td class="px-4 py-3">{{ $s->areaKerja->nama_area ?? '-' }} ({{ $s->areaKerja->bisnisUnit->nama_bisnis_unit ?? '-' }})</td>
                    <td class="px-4 py-3">{{ $s->barang->kode_barang }}</td>
                    <td class="px-4 py-3">{{ $s->barang->nama_barang }}</td>
                    <td class="px-4 py-3">{{ (float) $s->jumlah }}</td>
                    <td class="px-4 py-3">{{ $s->barang->satuan ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span x-show="!edit">{{ (float) $s->stok_minimum }}</span>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('supplies-bu.stok.minimum', $s->id) }}" class="flex items-center gap-1">
                            @csrf @method('PUT')
                            <input type="number" step="any" min="0" name="stok_minimum" value="{{ (float) $s->stok_minimum }}" aria-label="Stok minimum" required class="w-24 border rounded-lg px-2 py-1 text-sm focus:ring-2 focus:ring-blue-500">
                            <button type="submit" class="px-2 py-1 bg-blue-600 text-white rounded-lg text-xs">Simpan</button>
                            <button type="button" @click="edit = false" class="px-2 py-1 bg-gray-200 rounded-lg text-xs">Batal</button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        @if($s->jumlah <= 0)
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">Habis</span>
                        @elseif($s->jumlah <= $s->stok_minimum)
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Menipis</span>
                        @else
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">Aman</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $s->updated_at?->format('d M Y H:i') ?? '-' }}</td>
                    <td class="px-4 py-3">
                        @if($akses->kelolaArea($s->id_area_kerja))
                        <button type="button" x-show="!edit" @click="edit = true" class="text-blue-600 hover:underline text-xs font-semibold"><i class="fas fa-edit mr-1"></i>Edit Min</button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="py-10 text-center text-gray-500">Belum ada data stok</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($stok->hasPages())<div class="mt-4">{{ $stok->links() }}</div>@endif
</div>
@endsection
