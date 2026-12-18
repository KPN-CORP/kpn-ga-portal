@extends('layouts.app_work_sidebar')

@section('title', 'Input Harian')
@section('breadcrumb', 'Input Harian')

@section('content')
@php $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ','); @endphp
<div class="bg-white p-6 rounded-lg shadow max-w-4xl">
    <div class="flex flex-wrap justify-between items-end gap-3 mb-2">
        <div>
            <h2 class="text-xl font-semibold">Input Harian</h2>
            <p class="text-sm text-gray-500 mt-1">Isi jumlah pekerjaan yang selesai pada {{ $tanggal->isoFormat('dddd, D MMMM Y') }}. Kosongkan jika tidak ada.</p>
        </div>
        <form method="GET" action="{{ route('work-reports.input-harian.index') }}">
            <label for="tanggal" class="block text-xs font-semibold text-gray-600 mb-1">Tanggal</label>
            <input type="date" id="tanggal" name="tanggal" value="{{ $tanggal->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" required
                   class="rounded-md border-gray-300 py-1.5 px-3" onchange="if (this.value) this.form.submit()">
        </form>
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded my-4">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded my-4">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif

    @if($categories->isEmpty())
        <div class="py-8 text-center text-gray-500">
            Belum ada kategori dengan cara hitung "Input angka".
            @if(auth()->user()->canSetWorkTarget())
                <a href="{{ route('work-reports.targets.index') }}" class="text-blue-600 underline">Atur di Target Pekerjaan</a>
            @else
                Hubungi pengguna yang memiliki akses untuk mengisi target.
            @endif
        </div>
    @else
    <form method="POST" action="{{ route('work-reports.input-harian.store') }}" class="mt-4">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal->format('Y-m-d') }}">

        <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Catatan (opsional)</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">{{ $tanggal->isoFormat('MMM Y') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($categories as $cat)
                    @php
                        $baris = $isian->get($cat->id);
                        $laporan = (int) $totalLaporan->get($cat->id, 0);
                        $total = (int) $totalAngka->get($cat->id, 0) + $laporan;
                        $target = $targets->get($cat->id);
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            {{ $cat->name }}
                            @if($baris)
                                <div class="text-xs text-gray-400">Diisi {{ optional($baris->updater)->name ?? '-' }}, {{ $baris->updated_at->isoFormat('D MMM Y HH:mm') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <input type="hidden" name="awal_qty[{{ $cat->id }}]" value="{{ old('awal_qty.' . $cat->id, optional($baris)->qty) }}">
                            <input type="hidden" name="awal_note[{{ $cat->id }}]" value="{{ old('awal_note.' . $cat->id, optional($baris)->note) }}">
                            <input type="number" min="0" max="100000" step="1" inputmode="numeric" aria-label="Jumlah {{ $cat->name }}"
                                   name="qty[{{ $cat->id }}]" value="{{ old('qty.' . $cat->id, optional($baris)->qty) }}"
                                   class="w-32 text-right rounded-md border-gray-300 py-1.5 px-3" placeholder="-">
                        </td>
                        <td class="px-4 py-3">
                            <input type="text" maxlength="255" aria-label="Catatan {{ $cat->name }}"
                                   name="note[{{ $cat->id }}]" value="{{ old('note.' . $cat->id, optional($baris)->note) }}"
                                   class="w-full rounded-md border-gray-300 py-1.5 px-3">
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <span class="font-semibold">{{ $fmt($total) }}</span>@if($target) / {{ $fmt($target / 12) }}@endif
                            @if($laporan)<div class="text-xs text-gray-400">termasuk {{ $laporan }} laporan</div>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <p class="text-xs text-gray-500 mt-2">Pekerjaan yang sudah dibuat laporannya jangan diisi lagi di sini, karena keduanya dijumlahkan.</p>

        <div class="flex justify-end gap-2 mt-6">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md">Simpan</button>
        </div>
    </form>
    @endif
</div>
@endsection
