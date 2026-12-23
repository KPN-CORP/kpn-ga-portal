@extends('layouts.hsrm-app')

@section('title', 'Data Ganda')
@section('page-title', 'Data Ganda')

@php
    $statusBadge = fn($s) => [
        'verified' => 'bg-green-100 text-green-700',
        'pending'  => 'bg-amber-100 text-amber-700',
        'revision' => 'bg-red-100 text-red-700',
    ][$s] ?? 'bg-gray-100 text-gray-700';
@endphp

@section('content')
<div class="space-y-6">
    <div class="bg-blue-50 border border-blue-200 text-blue-800 rounded-lg p-4 text-sm">
        Daftar data yang terinput lebih dari sekali. Sistem <b>tidak menghapus otomatis</b>:
        bandingkan tiap grup, buka detailnya bila perlu, lalu hapus yang dobel. Data terakhir di grup tidak bisa dihapus dari halaman ini.
        Setiap penghapusan tercatat di Logs.
        <ul class="list-disc ml-5 mt-2 text-blue-700">
            <li>Sertifikat: area, tipe, nomor dan nama sama. Nomor <b>NA</b> / kosong / "-" tidak dihitung.</li>
            <li>Peralatan: semua isian sama dan memakai file foto yang sama (atau sama-sama tanpa foto).</li>
        </ul>
    </div>

    {{-- ================= Sertifikat ================= --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold">📄 Sertifikat</h3>
            <span class="text-sm text-gray-500">{{ $certificateGroups->count() }} grup, {{ $certificateGroups->sum(fn($g) => $g->count() - 1) }} data lebih</span>
        </div>

        @forelse($certificateGroups as $group)
            @php $first = $group->first(); @endphp
            <div class="bg-white rounded-lg shadow-sm border mb-4 overflow-x-auto">
                <div class="px-4 py-2 bg-gray-50 border-b text-sm">
                    <b>{{ $first->employee_name }}</b>
                    <span class="font-mono text-xs ml-2">{{ $first->nik }}</span>
                    <span class="text-gray-500 ml-2">· {{ $first->certificateType->name ?? $first->custom_certificate_type ?? '-' }} · {{ $first->area->nama_area ?? '-' }}</span>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-gray-500">
                        <tr>
                            <th class="p-2 text-left">No.</th>
                            <th class="p-2 text-left">Status</th>
                            <th class="p-2 text-left">Expired</th>
                            <th class="p-2 text-left">Instansi</th>
                            <th class="p-2 text-left">Lampiran</th>
                            <th class="p-2 text-left">PIC</th>
                            <th class="p-2 text-left">Diinput</th>
                            <th class="p-2 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group as $c)
                        <tr class="border-t">
                            <td class="p-2">{{ $loop->iteration }}@if($loop->first) <span class="text-xs text-gray-400">(paling awal)</span>@endif</td>
                            <td class="p-2"><span class="px-2 py-0.5 rounded text-xs {{ $statusBadge($c->status_verif) }}">{{ $c->status_verif }}</span></td>
                            <td class="p-2">{{ optional($c->expired_date)->format('d-m-Y') ?? '-' }}</td>
                            <td class="p-2">{{ $c->instansi_pengurusan ?: '-' }}</td>
                            <td class="p-2">{!! $c->attachment_path ? '<span class="text-green-600">Ada</span>' : '<span class="text-gray-400">-</span>' !!}</td>
                            <td class="p-2">{{ $c->pic->name ?? '-' }}</td>
                            <td class="p-2 whitespace-nowrap">{{ optional($c->created_at)->format('d-m-Y H:i') }}</td>
                            <td class="p-2 text-center whitespace-nowrap">
                                <a href="{{ route('hsrm.certificates.show', $c) }}" target="_blank" class="text-gray-600 hover:text-gray-800 mr-3" title="Detail"><i class="fas fa-eye"></i></a>
                                <form method="POST" action="{{ route('hsrm.duplicates.destroy', ['certificate', $c->id]) }}" class="inline"
                                      onsubmit="return confirm(@js('Hapus sertifikat no. ' . $loop->iteration . ' (diinput ' . optional($c->created_at)->format('d-m-Y H:i') . ') sebagai data ganda?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="Hapus data ganda"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="bg-white rounded-lg border p-4 text-center text-gray-500 text-sm">Tidak ada sertifikat ganda.</div>
        @endforelse
    </div>

    {{-- ================= Peralatan ================= --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold">🧯 Peralatan</h3>
            <span class="text-sm text-gray-500">{{ $equipmentGroups->count() }} grup, {{ $equipmentGroups->sum(fn($g) => $g->count() - 1) }} data lebih</span>
        </div>

        @forelse($equipmentGroups as $group)
            @php $first = $group->first(); @endphp
            <div class="bg-white rounded-lg shadow-sm border mb-4 overflow-x-auto">
                <div class="px-4 py-2 bg-gray-50 border-b text-sm">
                    <b>{{ $first->name }}</b>
                    <span class="text-gray-500 ml-2">· {{ $first->equipmentType->name ?? $first->custom_equipment_type ?? '-' }} · {{ $first->capacity }} · {{ $first->location ?: '-' }} · {{ $first->area->nama_area ?? '-' }}</span>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-gray-500">
                        <tr>
                            <th class="p-2 text-left">No.</th>
                            <th class="p-2 text-left">Status</th>
                            <th class="p-2 text-left">Jumlah</th>
                            <th class="p-2 text-left">Expired</th>
                            <th class="p-2 text-left">PIC</th>
                            <th class="p-2 text-left">Diinput</th>
                            <th class="p-2 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group as $e)
                        <tr class="border-t">
                            <td class="p-2">{{ $loop->iteration }}@if($loop->first) <span class="text-xs text-gray-400">(paling awal)</span>@endif</td>
                            <td class="p-2"><span class="px-2 py-0.5 rounded text-xs {{ $statusBadge($e->status_verif) }}">{{ $e->status_verif }}</span></td>
                            <td class="p-2">{{ $e->total_items }}</td>
                            <td class="p-2">{{ optional($e->expired_date)->format('d-m-Y') ?? '-' }}</td>
                            <td class="p-2">{{ $e->pic->name ?? '-' }}</td>
                            <td class="p-2 whitespace-nowrap">{{ optional($e->created_at)->format('d-m-Y H:i') }}</td>
                            <td class="p-2 text-center whitespace-nowrap">
                                <a href="{{ route('hsrm.equipments.show', $e) }}" target="_blank" class="text-gray-600 hover:text-gray-800 mr-3" title="Detail"><i class="fas fa-eye"></i></a>
                                <form method="POST" action="{{ route('hsrm.duplicates.destroy', ['equipment', $e->id]) }}" class="inline"
                                      onsubmit="return confirm(@js('Hapus peralatan no. ' . $loop->iteration . ' (diinput ' . optional($e->created_at)->format('d-m-Y H:i') . ') sebagai data ganda?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="Hapus data ganda"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="bg-white rounded-lg border p-4 text-center text-gray-500 text-sm">Tidak ada peralatan ganda.</div>
        @endforelse
    </div>
</div>
@endsection
