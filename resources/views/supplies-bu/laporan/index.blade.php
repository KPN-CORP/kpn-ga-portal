@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Laporan')

@section('content')
<div class="space-y-6 text-sm text-gray-800 font-sans">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h2 class="text-xl font-semibold text-gray-800">Laporan</h2>
        <a href="{{ route('supplies-bu.laporan.excel', request()->except('page')) }}" class="inline-flex items-center justify-center px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700"><i class="fas fa-file-excel mr-1"></i> Unduh Excel</a>
    </div>
    @include('supplies-bu._pesan')

    <div class="bg-white border rounded-xl p-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" x-data="{ jenis: '{{ $filter['jenis'] }}' }">
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Jenis Laporan</label>
                <select name="jenis" x-model="jenis" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    @foreach(\App\Http\Controllers\SuppliesBu\LaporanController::JENIS as $k => $nama)<option value="{{ $k }}">{{ $nama }}</option>@endforeach
                </select>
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
            <div x-show="jenis != 'stok'">
                <label class="text-xs sm:text-sm font-medium text-gray-600">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ $filter['dari'] }}" placeholder="" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div x-show="jenis != 'stok'">
                <label class="text-xs sm:text-sm font-medium text-gray-600">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ $filter['sampai'] }}" placeholder="" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="lg:col-span-4 flex flex-col sm:flex-row gap-2 justify-end">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Terapkan</button>
                <a href="{{ route('supplies-bu.laporan.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white border rounded-xl overflow-x-auto">
        <table data-no-sort class="w-full text-sm min-w-[768px]">
            <thead class="bg-gray-50 text-gray-600">
                <tr>@foreach($kepala as $k)<th class="px-4 py-3 text-left whitespace-nowrap">{{ $k }}</th>@endforeach</tr>
            </thead>
            <tbody class="divide-y">
                @forelse($data as $baris)
                <tr class="hover:bg-gray-50">
                    @foreach($baris as $nilai)
                    <td class="px-4 py-3">{{ is_float($nilai) ? rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',') : $nilai }}</td>
                    @endforeach
                </tr>
                @empty
                <tr><td colspan="{{ count($kepala) }}" class="py-10 text-center text-gray-500">Tidak ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($data->hasPages())<div class="mt-4">{{ $data->links() }}</div>@endif
</div>
@endsection
