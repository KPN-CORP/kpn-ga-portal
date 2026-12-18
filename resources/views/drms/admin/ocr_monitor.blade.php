@extends('layouts.app_car_sidebar')
@section('title', 'Monitor OCR')

@section('content')
@php
    $warna = [
        'hijau'  => 'bg-green-50 border-green-200 text-green-800',
        'kuning' => 'bg-yellow-50 border-yellow-200 text-yellow-800',
        'merah'  => 'bg-red-50 border-red-200 text-red-800',
        'abu'    => 'bg-gray-50 border-gray-200 text-gray-700',
    ][$status[0]];
    $namaStatus = ['pending' => 'Menunggu', 'processing' => 'Diproses', 'done' => 'Selesai', 'failed' => 'Gagal'];
    $angka = fn ($v, $d = 0) => rtrim(rtrim(number_format($v, $d, ',', '.'), $d ? '0' : ''), ',');
    $field = 'border border-gray-300 rounded-lg px-3 py-2 text-sm';
@endphp
<div class="container mx-auto">
    <div class="mb-4">
        <h1 class="text-2xl font-bold">Monitor OCR</h1>
        <p class="text-gray-600 text-sm">Hasil baca foto odometer dan struk yang dikirim driver.</p>
    </div>

    <div class="border rounded-lg p-4 mb-4 {{ $warna }}" role="status">
        <p class="font-semibold">{{ $status[1] }}</p>
        <p class="text-sm">{{ $status[2] }}</p>
    </div>

    <form method="GET" action="{{ route('drms.admin.ocr-monitor') }}" class="bg-white rounded-lg shadow p-4 mb-4 flex flex-wrap gap-3 items-end">
        <div>
            <label for="hari" class="block text-xs font-medium text-gray-700 mb-1">Periode</label>
            <select id="hari" name="hari" class="{{ $field }}" onchange="this.form.submit()">
                @foreach($periode as $k => $v)<option value="{{ $k }}" {{ $hari === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="jenis" class="block text-xs font-medium text-gray-700 mb-1">Jenis foto</label>
            <select id="jenis" name="jenis" class="{{ $field }}" onchange="this.form.submit()">
                @foreach(['' => 'Semua', 'odometer' => 'Odometer', 'receipt' => 'Struk'] as $k => $v)<option value="{{ $k }}" {{ $jenis === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="hasil" class="block text-xs font-medium text-gray-700 mb-1">Tampilkan</label>
            <select id="hasil" name="hasil" class="{{ $field }}" onchange="this.form.submit()">
                @foreach(['' => 'Semua hasil', 'cek' => 'Perlu dicek (termasuk gagal)', 'gagal' => 'Gagal saja'] as $k => $v)<option value="{{ $k }}" {{ $hasil === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
            </select>
        </div>
    </form>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-xs text-gray-500">Foto masuk</p>
            <p class="text-2xl font-bold">{{ $ringkas['total'] }}</p>
            <p class="text-xs text-gray-500">
                @if($ringkas['antre']){{ $ringkas['antre'] }} masih antre @elseif($ringkas['detik'] !== null)umumnya selesai {{ $ringkas['detik'] }} detik @endif
            </p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-xs text-gray-500">Terbaca</p>
            <p class="text-2xl font-bold text-green-600">{{ $ringkas['baik'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-xs text-gray-500">Selesai, perlu dicek</p>
            <p class="text-2xl font-bold text-yellow-600">{{ $ringkas['cek'] }}</p>
            <p class="text-xs text-gray-500">hasil kosong atau tidak wajar</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-xs text-gray-500">Gagal</p>
            <p class="text-2xl font-bold text-red-600">{{ $ringkas['gagal'] }}</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-gray-500 uppercase border-b">
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Pengirim</th>
                    <th class="px-4 py-3">Foto</th>
                    <th class="px-4 py-3">Hasil baca</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftar as $j)
                    @php $r = $j->result ?? []; @endphp
                    <tr class="border-b align-top">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $j->created_at->isoFormat('D MMM Y HH:mm') }}<div class="text-xs text-gray-400">#{{ $j->id }}</div></td>
                        <td class="px-4 py-3">{{ $j->user->name ?? '-' }}<div class="text-xs text-gray-500">{{ $j->vehicle->plate_number ?? 'Kendaraan tidak tercatat' }}</div></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $j->kind === 'odometer' ? 'Odometer' : 'Struk' }}</td>
                        <td class="px-4 py-3">
                            @if($j->status !== 'done')
                                -
                            @elseif($j->kind === 'odometer')
                                <span class="font-semibold">{{ isset($r['value']) ? $angka($r['value']) . ' km' : '-' }}</span>
                                @if(isset($r['last_km']))<div class="text-xs text-gray-500">km terakhir {{ $angka($r['last_km']) }}</div>@endif
                            @else
                                <span class="font-semibold">{{ isset($r['total']) ? 'Rp ' . $angka($r['total']) : 'Total -' }}</span>
                                <div class="text-xs text-gray-500">
                                    @if(isset($r['liters'])){{ $angka($r['liters'], 3) }} liter @endif
                                    @if(isset($r['kwh'])){{ $angka($r['kwh'], 2) }} kWh @endif
                                    {{ $r['fuel_type'] ?? '' }}
                                </div>
                            @endif
                            @if(!empty($r['raw']))
                                <details class="mt-1 text-xs text-gray-500">
                                    <summary class="cursor-pointer text-blue-600">Teks yang terbaca</summary>
                                    <div class="mt-1 max-w-md">{{ implode(' | ', $r['raw']) }}</div>
                                </details>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $j->status === 'failed' ? 'bg-red-100 text-red-700' : ($j->daftar_masalah ? 'bg-yellow-100 text-yellow-700' : ($j->status === 'done' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700')) }}">{{ $j->status === 'done' && $j->daftar_masalah ? 'Perlu dicek' : ($namaStatus[$j->status] ?? $j->status) }}</span>
                            @if($j->status !== 'failed')
                                @foreach($j->daftar_masalah as $m)<div class="text-xs text-gray-600 mt-1">{{ $m }}</div>@endforeach
                            @elseif($j->error)
                                <div class="text-xs text-gray-600 mt-1 max-w-md" style="overflow-wrap:anywhere">{{ $j->error }}</div>
                            @endif
                            @if($j->score !== null)<div class="text-xs text-gray-400 mt-1">Keyakinan {{ round($j->score * 100) }}%</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Tidak ada foto untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftar->links() }}</div>
    <p class="text-xs text-gray-500 mt-4">"Terbaca" berarti hasilnya ada dan wajar, belum tentu persis sama dengan foto. Foto OCR dihapus setelah dibaca.</p>
</div>
@endsection
