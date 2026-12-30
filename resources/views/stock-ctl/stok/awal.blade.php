@extends('layouts.app_stock_sidebar')
@section('title', 'Input Stok Awal')

@section('content')
<div class="space-y-6 text-sm text-gray-800 font-sans max-w-2xl">
    <div class="flex justify-between items-center">
        <h2 class="text-xl font-semibold text-gray-800">Input Stok Awal</h2>
        <a href="{{ route('stock-ctl.stok.index') }}" class="text-blue-600 hover:underline">← Kembali</a>
    </div>

    <div class="bg-white border rounded-xl p-6">
        <form method="POST" action="{{ route('stock-ctl.stok.awal.store') }}">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-600 mb-1">Area Kerja</label>
                @include('stock-ctl.partials.pilih-cari', [
                    'nama' => 'id_area_kerja', 'label' => 'Area', 'petunjuk' => 'Cari nama area atau bisnis unit...',
                    'pilihan' => $areas->loadMissing('bisnisUnit')->mapWithKeys(fn ($a) => [$a->id_area_kerja => $a->nama_area . ' (' . ($a->bisnisUnit->nama_bisnis_unit ?? '-') . ')']),
                ])
                @error('id_area_kerja') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-600 mb-1">Barang</label>
                @include('stock-ctl.partials.pilih-cari', [
                    'nama' => 'id_barang', 'label' => 'Barang', 'petunjuk' => 'Cari nama atau kode barang...',
                    'pilihan' => $barang->mapWithKeys(fn ($b) => [$b->id_barang => $b->kode_barang . ' - ' . $b->nama_barang]),
                ])
                @error('id_barang') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-600 mb-1">Jumlah Awal</label>
                <input type="number" step="0.01" name="jumlah" value="{{ old('jumlah') }}" 
                       class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" required>
                @error('jumlah') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-600 mb-1">Stok Minimum (opsional)</label>
                <input type="number" step="0.01" name="stok_minimum" value="{{ old('stok_minimum', 0) }}" 
                       class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('stock-ctl.stok.index') }}" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection