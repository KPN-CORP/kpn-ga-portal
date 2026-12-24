@extends('layouts.hsrm-app')

@section('title', 'Duplicate Data')
@section('page-title', 'Duplicate Data')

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
        Data that was entered more than once. The system <b>never deletes automatically</b>:
        compare each group, open the details if needed, then delete the duplicates. The last item in a group cannot be deleted from this page.
        Every deletion is recorded in Logs.
        <ul class="list-disc ml-5 mt-2 text-blue-700">
            <li>Certificates: same area, type, number and name. Numbers <b>NA</b> / empty / "-" are not counted.</li>
            <li>Equipments: all fields are the same and use the same photo file (or both have no photo).</li>
        </ul>
    </div>

    {{-- ================= Certificates ================= --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold">📄 Certificates</h3>
            <span class="text-sm text-gray-500">{{ $certificateGroups->count() }} group(s), {{ $certificateGroups->sum(fn($g) => $g->count() - 1) }} extra item(s)</span>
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
                            <th class="p-2 text-left">Issuer</th>
                            <th class="p-2 text-left">Attachment</th>
                            <th class="p-2 text-left">PIC</th>
                            <th class="p-2 text-left">Entered</th>
                            <th class="p-2 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group as $c)
                        <tr class="border-t">
                            <td class="p-2">{{ $loop->iteration }}@if($loop->first) <span class="text-xs text-gray-400">(earliest)</span>@endif</td>
                            <td class="p-2"><span class="px-2 py-0.5 rounded text-xs {{ $statusBadge($c->status_verif) }}">{{ $c->status_verif }}</span></td>
                            <td class="p-2">{{ optional($c->expired_date)->format('d-m-Y') ?? '-' }}</td>
                            <td class="p-2">{{ $c->instansi_pengurusan ?: '-' }}</td>
                            <td class="p-2">{!! $c->attachment_path ? '<span class="text-green-600">Yes</span>' : '<span class="text-gray-400">-</span>' !!}</td>
                            <td class="p-2">{{ $c->pic->name ?? '-' }}</td>
                            <td class="p-2 whitespace-nowrap">{{ optional($c->created_at)->format('d-m-Y H:i') }}</td>
                            <td class="p-2 text-center whitespace-nowrap">
                                <a href="{{ route('hsrm.certificates.show', $c) }}" target="_blank" class="text-gray-600 hover:text-gray-800 mr-3" title="Detail"><i class="fas fa-eye"></i></a>
                                <form method="POST" action="{{ route('hsrm.duplicates.destroy', ['certificate', $c->id]) }}" class="inline"
                                      onsubmit="return confirm(@js('Delete certificate no. ' . $loop->iteration . ' (entered ' . optional($c->created_at)->format('d-m-Y H:i') . ') as a duplicate?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="Delete duplicate"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="bg-white rounded-lg border p-4 text-center text-gray-500 text-sm">No duplicate certificates.</div>
        @endforelse
    </div>

    {{-- ================= Equipments ================= --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold">🧯 Equipments</h3>
            <span class="text-sm text-gray-500">{{ $equipmentGroups->count() }} group(s), {{ $equipmentGroups->sum(fn($g) => $g->count() - 1) }} extra item(s)</span>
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
                            <th class="p-2 text-left">Qty</th>
                            <th class="p-2 text-left">Expired</th>
                            <th class="p-2 text-left">PIC</th>
                            <th class="p-2 text-left">Entered</th>
                            <th class="p-2 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group as $e)
                        <tr class="border-t">
                            <td class="p-2">{{ $loop->iteration }}@if($loop->first) <span class="text-xs text-gray-400">(earliest)</span>@endif</td>
                            <td class="p-2"><span class="px-2 py-0.5 rounded text-xs {{ $statusBadge($e->status_verif) }}">{{ $e->status_verif }}</span></td>
                            <td class="p-2">{{ $e->total_items }}</td>
                            <td class="p-2">{{ optional($e->expired_date)->format('d-m-Y') ?? '-' }}</td>
                            <td class="p-2">{{ $e->pic->name ?? '-' }}</td>
                            <td class="p-2 whitespace-nowrap">{{ optional($e->created_at)->format('d-m-Y H:i') }}</td>
                            <td class="p-2 text-center whitespace-nowrap">
                                <a href="{{ route('hsrm.equipments.show', $e) }}" target="_blank" class="text-gray-600 hover:text-gray-800 mr-3" title="Detail"><i class="fas fa-eye"></i></a>
                                <form method="POST" action="{{ route('hsrm.duplicates.destroy', ['equipment', $e->id]) }}" class="inline"
                                      onsubmit="return confirm(@js('Delete equipment no. ' . $loop->iteration . ' (entered ' . optional($e->created_at)->format('d-m-Y H:i') . ') as a duplicate?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="Delete duplicate"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="bg-white rounded-lg border p-4 text-center text-gray-500 text-sm">No duplicate equipments.</div>
        @endforelse
    </div>
</div>
@endsection
