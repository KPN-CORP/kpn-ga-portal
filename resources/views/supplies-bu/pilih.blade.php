{{-- Pemilih bagian E-Supplies, hanya untuk yang punya akses ke keduanya --}}
@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Pilih Bagian')

@section('content')
<div class="space-y-6 text-sm text-gray-800 font-sans max-w-2xl">
    <div>
        <h2 class="text-xl font-semibold text-gray-800">E-Supplies</h2>
        <p class="text-sm text-gray-600 mt-1">Anda punya akses ke dua bagian. Data dan stoknya terpisah.</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach([
            ['E-Supplies GA', 'Permintaan supplies ke GA, dengan satu persetujuan admin.', route('supplies.permintaan.index'), 'fa-building'],
            [$judulBu, 'Permintaan supplies bisnis unit, dengan persetujuan atasan dan admin area.', route('supplies-bu.beranda'), 'fa-warehouse'],
        ] as [$nama, $ket, $url, $ikon])
        <a href="{{ $url }}" class="block bg-white border rounded-xl p-6 hover:bg-blue-50 transition">
            <i class="fas {{ $ikon }} text-lg text-blue-600"></i>
            <div class="font-semibold text-gray-800 mt-3">{{ $nama }}</div>
            <p class="text-xs text-gray-500 mt-1">{{ $ket }}</p>
        </a>
        @endforeach
    </div>
</div>
@endsection
