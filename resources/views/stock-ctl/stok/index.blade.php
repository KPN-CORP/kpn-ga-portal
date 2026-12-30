@extends('layouts.app_stock_sidebar')
@section('title', 'Stok')

@section('content')
<style>[x-cloak]{display:none !important;}</style>
<div class="space-y-6 text-sm text-gray-800 font-sans">
    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3">{{ $errors->first() }}</div>
    @endif
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h2 class="text-xl font-semibold text-gray-800">Stok</h2>
        <div class="flex gap-2">
            <a href="{{ route('stock-ctl.stok.awal') }}" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700">
                <i class="fas fa-plus mr-1"></i> Stok Awal
            </a>
            <a href="{{ route('stock-ctl.transaksi.masuk') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">
                <i class="fas fa-arrow-down mr-1"></i> Barang Masuk
            </a>
        </div>
    </div>

    {{-- Filter --}}
    <div class="bg-white border rounded-xl p-4">
        <form method="GET" action="{{ route('stock-ctl.stok.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <label class="text-sm font-medium text-gray-600">Area Kerja</label>
                <div class="mt-1">
                    @include('stock-ctl.partials.pilih-cari', [
                        'nama' => 'id_area_kerja', 'label' => 'Area', 'petunjuk' => 'Cari nama area atau bisnis unit...',
                        'teksSemua' => 'Semua Area', 'nilaiAwal' => request('id_area_kerja'),
                        'pilihan' => $areas->loadMissing('bisnisUnit')->mapWithKeys(fn ($a) => [$a->id_area_kerja => $a->nama_area . ' (' . ($a->bisnisUnit->nama_bisnis_unit ?? '-') . ')']),
                    ])
                </div>
            </div>
            <div>
                <label class="text-sm font-medium text-gray-600">Barang</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari barang" 
                       class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Filter</button>
                <a href="{{ route('stock-ctl.stok.index') }}" class="px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div class="bg-white border rounded-xl overflow-x-auto">
        <table data-server class="w-full text-sm min-w-[768px]">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th data-sort="area" class="px-4 py-3 text-left">Area</th>
                    <th data-sort="kode" class="px-4 py-3 text-left">Kode Barang</th>
                    <th data-sort="nama" class="px-4 py-3 text-left">Nama Barang</th>
                    <th data-sort="jumlah" class="px-4 py-3 text-left">Jumlah</th>
                    <th data-sort="satuan" class="px-4 py-3 text-left">Satuan</th>
                    <th data-sort="minimum" class="px-4 py-3 text-left">Stok Minimum</th>
                    <th data-sort="status" class="px-4 py-3 text-left">Status</th>
                    <th data-sort="update" class="px-4 py-3 text-left">Update Terakhir</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($stok as $item)
                <tr class="hover:bg-gray-50" x-data="{ edit: false }">
                    <td class="px-4 py-3">
                        {{ $item->areaKerja->nama_area ?? '-' }} 
                        ({{ $item->areaKerja->bisnisUnit->nama_bisnis_unit ?? '-' }})
                    </td>
                    <td class="px-4 py-3">{{ $item->barang->kode_barang ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->barang->nama_barang ?? '-' }}</td>
                    <td class="px-4 py-3">{{ number_format($item->jumlah) }}</td>
                    <td class="px-4 py-3">{{ $item->barang->satuan ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span x-show="!edit">{{ number_format($item->stok_minimum) }}</span>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('stock-ctl.stok.minimum', $item->id_stok) }}" class="flex items-center gap-1">
                            @csrf
                            @method('PUT')
                            <input type="number" step="any" min="0" name="stok_minimum" value="{{ $item->stok_minimum + 0 }}"
                                   class="w-24 border rounded-lg px-2 py-1 text-sm focus:ring-2 focus:ring-blue-500" required>
                            <button type="submit" class="px-2 py-1 bg-blue-600 text-white rounded-lg text-xs">Simpan</button>
                            <button type="button" @click="edit = false" class="px-2 py-1 bg-gray-200 rounded-lg text-xs">Batal</button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        @if($item->jumlah <= 0)
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">Habis</span>
                        @elseif($item->jumlah <= $item->stok_minimum)
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Menipis</span>
                        @else
                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">Masih</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $item->last_update ? \Carbon\Carbon::parse($item->last_update)->format('d M Y H:i') : '-' }}</td>
                    <td class="px-4 py-3">
                        <button type="button" x-show="!edit" @click="edit = true" class="text-blue-600 hover:underline text-xs font-semibold">
                            <i class="fas fa-edit mr-1"></i>Edit Min
                        </button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="py-10 text-center text-gray-500">Belum ada data stok</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($stok->hasPages())
        <div class="mt-4">{{ $stok->links() }}</div>
    @endif
</div>
@endsection