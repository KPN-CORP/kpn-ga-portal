@extends('layouts.app_supplies_sidebar')
@section('title', 'Lantai Pemohon')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <h2 class="text-xl font-semibold text-gray-800">Lantai Pemohon</h2>
    </div>

    @unless($siap)
    <div role="alert" class="p-4 rounded-lg border bg-yellow-50 border-yellow-200 text-yellow-800 text-sm">Belum bisa disimpan: tabel {{ \App\Support\SuppliesLantai::TABEL_PEMOHON }} belum dibuat di database.</div>
    @endunless

    <form method="POST" action="{{ route('supplies.lantai-pemohon.update') }}" class="bg-white border rounded-xl overflow-hidden">
        @csrf @method('PUT')
        <p class="p-4 text-sm text-gray-600">Pilih posisi lantai tiap orang. Dipakai di grafik hanya untuk permintaan yang lantainya tidak dipilih di form dan tidak disebut di catatan.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left">Pemohon</th>
                        <th class="px-4 py-3 text-left">Posisi Lantai</th>
                        <th class="px-4 py-3 text-right">Tanpa Lantai</th>
                        <th class="px-4 py-3 text-right">Total Permintaan</th>
                        <th class="px-4 py-3 text-left">Lantai yang Sudah Tercatat</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($pemohon as $p)
                    @php $dipilih = old('lantai.' . $p['id'], $p['lantai']); @endphp
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $p['nama'] }}</td>
                        <td class="px-4 py-2">
                            <select name="lantai[{{ $p['id'] }}]" aria-label="Posisi lantai {{ $p['nama'] }}" class="border rounded-lg px-3 py-2 text-sm" @disabled(!$siap)>
                                <option value="">Belum diatur</option>
                                @foreach($pilihan as $l)
                                <option value="{{ $l }}" @selected($dipilih === $l)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-2 text-right">{{ $p['kosong'] }}</td>
                        <td class="px-4 py-2 text-right">{{ $p['total'] }}</td>
                        <td class="px-4 py-2 text-gray-600">{{ $p['sebut']->map(fn ($n, $l) => "$l ({$n}x)")->implode(', ') ?: '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-10 text-center text-gray-500">Belum ada permintaan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 flex justify-end">
            <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white" @disabled(!$siap)>Simpan</button>
        </div>
    </form>
</div>
@endsection
