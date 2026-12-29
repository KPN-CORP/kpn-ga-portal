@extends('layouts.app_supplies_bu_sidebar')
@php $awal = $jenis === 'awal'; @endphp
@section('title', $awal ? 'Input Stok Awal' : 'Barang Masuk')

@section('content')
<div class="space-y-6 text-sm text-gray-800 font-sans max-w-2xl"
     x-data="{ area: '{{ old('id_area_kerja', $areas->count() === 1 ? $areas->first()->id_area_kerja : '') }}', barang: '{{ old('id_barang') }}',
               unit: {{ Js::from($areas->pluck('id_bisnis_unit', 'id_area_kerja')) }}, stok: {{ Js::from($stok) }} }">
    <div class="flex justify-between items-center">
        <h2 class="text-xl font-semibold text-gray-800">{{ $awal ? 'Input Stok Awal' : 'Barang Masuk' }}</h2>
        <a href="{{ route('supplies-bu.stok.index') }}" class="text-blue-600 hover:underline">← Kembali</a>
    </div>
    @include('supplies-bu._pesan')

    <div class="bg-white border rounded-xl p-6">
        <form method="POST" action="{{ route('supplies-bu.stok.simpan', $jenis) }}" x-data="{ kirim: false }" @submit="kirim = true">
            @csrf
            <div class="mb-4">
                <label for="id_area_kerja" class="block text-sm font-medium text-gray-600 mb-1">Area Kerja</label>
                <select name="id_area_kerja" id="id_area_kerja" x-model="area" @change="barang = ''" required class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih Area --</option>
                    @foreach($areas as $a)<option value="{{ $a->id_area_kerja }}">{{ $a->nama_area }} ({{ $a->bisnisUnit->nama_bisnis_unit ?? '-' }})</option>@endforeach
                </select>
            </div>
            <div class="mb-4">
                <label for="id_barang" class="block text-sm font-medium text-gray-600 mb-1">Barang</label>
                <select name="id_barang" id="id_barang" x-model="barang" required class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih Barang --</option>
                    @foreach($barang as $b)<option value="{{ $b->id }}" x-show="unit[area] == {{ $b->id_bisnis_unit }}" :disabled="unit[area] != {{ $b->id_bisnis_unit }}">{{ $b->kode_barang }} - {{ $b->nama_barang }}{{ $b->satuan ? " ({$b->satuan})" : '' }}</option>@endforeach
                </select>
            </div>
            <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                <span class="font-medium">Stok saat ini di area tersebut:</span>
                <span class="ml-2 text-blue-600 font-bold" x-text="area && barang ? (stok[barang + '-' + area] ?? 0) : '-'"></span>
            </div>
            <div class="mb-4">
                <label for="jumlah" class="block text-sm font-medium text-gray-600 mb-1">{{ $awal ? 'Jumlah Awal' : 'Jumlah Masuk' }}</label>
                <input type="number" step="0.01" min="0.01" name="jumlah" id="jumlah" value="{{ old('jumlah') }}" required class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            @if($awal)
            <div class="mb-4">
                <label for="stok_minimum" class="block text-sm font-medium text-gray-600 mb-1">Stok Minimum (opsional)</label>
                <input type="number" step="0.01" min="0" name="stok_minimum" id="stok_minimum" value="{{ old('stok_minimum', 0) }}" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            @else
            <div class="mb-4">
                <label for="no_ref" class="block text-sm font-medium text-gray-600 mb-1">Nomor Referensi (Faktur/PO) <span class="text-red-500">*</span></label>
                <input type="text" name="no_ref" id="no_ref" value="{{ old('no_ref') }}" maxlength="100" required placeholder="Contoh: PO-2026-0012" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                <p class="text-xs text-gray-500 mt-1">Wajib diisi agar barang masuk bisa ditelusuri ke dokumen sumbernya.</p>
            </div>
            @endif
            <div class="mb-4">
                <label for="keterangan" class="block text-sm font-medium text-gray-600 mb-1">Keterangan</label>
                <textarea name="keterangan" id="keterangan" rows="3" maxlength="500" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">{{ old('keterangan') }}</textarea>
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ route('supplies-bu.stok.index') }}" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</a>
                <button type="submit" :disabled="kirim" class="px-4 py-2 bg-blue-600 text-white rounded-lg disabled:opacity-50">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
