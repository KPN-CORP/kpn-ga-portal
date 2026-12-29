@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Approval L1 (Atasan)')

@section('content')
@include('partials.drawer')
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="{ setuju: null, tolak: null, detail: null, kirim: false }">
    <div>
        <h2 class="text-xl font-semibold text-gray-800">Approval L1 (Atasan)</h2>
        @if($permintaan->isNotEmpty())
            <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">{{ $permintaan->count() }} menunggu</span>
        @endif
    </div>
    @include('supplies-bu._pesan')

    <div class="bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[768px]">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    @foreach(['No.', 'Tanggal', 'Pemohon', 'Area', 'Barang', 'Jumlah', 'Alasan', 'Aksi'] as $k)<th class="px-4 py-3 text-left">{{ $k }}</th>@endforeach
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($permintaan as $item)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->no_tampil }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3">{{ $item->pemohon->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->areaKerja->nama_area ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->barang->nama_barang ?? '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ (float) $item->jumlah }} {{ $item->barang->satuan ?? '' }}</td>
                    <td class="px-4 py-3">{{ $item->keterangan }}</td>
                    <td class="px-4 py-3">@include('supplies-bu.approval._aksi', ['boleh' => true])</td>
                </tr>
                @empty
                <tr><td colspan="8" class="py-10 text-center text-gray-500">Tidak ada permintaan yang menunggu persetujuan Anda</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('supplies-bu.approval._putusan', ['url' => url('supplies-bu/approval/l1')])
    @include('supplies-bu._detail')
</div>
@endsection
