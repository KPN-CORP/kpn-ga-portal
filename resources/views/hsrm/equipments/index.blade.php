@extends('layouts.hsrm-app')

@section('title', 'Equipments')
@section('page-title', 'Equipments Management')

@section('content')
<div class="flex flex-wrap justify-between items-center mb-4 gap-2">
    <div class="flex gap-2">
        @if(\App\Helpers\HsrmRole::canWrite() && (auth()->user()->hsrmAreas->isNotEmpty() || \App\Helpers\HsrmRole::isAdmin()))
        <a href="{{ route('hsrm.equipments.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
            <i class="fas fa-plus mr-1"></i> Add Equipment
        </a>
        @endif
        <a href="{{ route('hsrm.equipments.export', request()->all()) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700 transition">
            <i class="fas fa-file-excel mr-1"></i> Export Excel
        </a>
    </div>

    <form method="GET" action="{{ route('hsrm.equipments.index') }}" class="flex flex-wrap gap-2 items-center w-full md:w-auto">
        <input type="text" name="search" placeholder="Search..." value="{{ request('search') }}" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 flex-1 min-w-[120px]">
        <select name="status_verif" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 max-w-full">
            <option value="">All Status</option>
            <option value="pending" {{ request('status_verif') == 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="verified" {{ request('status_verif') == 'verified' ? 'selected' : '' }}>Verified</option>
            <option value="revision" {{ request('status_verif') == 'revision' ? 'selected' : '' }}>Revision</option>
        </select>
        <div class="relative inline-block">
            <input type="text" id="area_name_filter" list="area-datalist-eq" autocomplete="off"
                   placeholder="Cari area..."
                   value="{{ optional($areas->firstWhere('id_area_kerja', request('area_id')))->nama_area }}"
                   class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 w-40">
            <input type="hidden" name="area_id" id="area_id_filter" value="{{ request('area_id') }}">
            <datalist id="area-datalist-eq">
                <option value="">All Areas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->nama_area }}" data-id="{{ $area->id_area_kerja }}"></option>
                @endforeach
            </datalist>
        </div>

        {{-- 🔽 FILTER TYPE --}}
        <select name="equipment_type_id" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 max-w-full">
            <option value="">All Types</option>
            @foreach($equipmentTypes as $type)
                <option value="{{ $type->id }}" {{ request('equipment_type_id') == $type->id ? 'selected' : '' }}>
                    {{ $type->name }}
                </option>
            @endforeach
        </select>

        {{-- 🔽 FILTER LOCATION --}}
        <input type="text" name="location" list="location-datalist-eq" autocomplete="off"
               placeholder="Location..." value="{{ request('location') }}"
               class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 w-36">
        <datalist id="location-datalist-eq">
            @foreach($locations as $loc)
                <option value="{{ $loc }}"></option>
            @endforeach
        </datalist>

        {{-- 🔽 FILTER CAPACITY --}}
        <select name="capacity" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 max-w-full">
            <option value="">All Capacity</option>
            @foreach($capacities as $cap)
                <option value="{{ $cap }}" {{ (string) request('capacity') === (string) $cap ? 'selected' : '' }}>{{ $cap }}</option>
            @endforeach
        </select>

        <input type="date" name="expired_from" value="{{ request('expired_from') }}" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" placeholder="Expired From">
        <input type="date" name="expired_to" value="{{ request('expired_to') }}" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" placeholder="Expired To">

        {{-- FILTER STATUS (Active/Warning/Expired) --}}
        <select name="status" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 max-w-full">
            <option value="">All Status (Expiry)</option>
            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
            <option value="warning" {{ request('status') == 'warning' ? 'selected' : '' }}>Warning</option>
            <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
        </select>

        {{-- FILTER RECOMMENDATION --}}
        <select name="rekomendasi" class="border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 max-w-full">
            <option value="">All Recommendation</option>
            <option value="recommended" {{ request('rekomendasi') == 'recommended' ? 'selected' : '' }}>Recommended</option>
            <option value="dash" {{ request('rekomendasi') == 'dash' ? 'selected' : '' }}>-</option>
        </select>

        <button type="submit" class="px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Filter</button>
        <a href="{{ route('hsrm.equipments.index') }}" class="px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Clear</a>
    </form>
</div>

{{-- TABEL VIEW (Desktop & Tablet) --}}
<div class="hidden md:block bg-white rounded-xl soft-shadow border soft-border overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 text-left border-b soft-border">
                <th class="p-3 font-semibold text-gray-600">Area</th>
                <th class="p-3 font-semibold text-gray-600">Name</th>
                <th class="p-3 font-semibold text-gray-600">Type</th>
                <th class="p-3 font-semibold text-gray-600">Location</th>
                <th class="p-3 font-semibold text-gray-600">Capacity</th>
                <th class="p-3 font-semibold text-gray-600">Total Items</th>
                <th class="p-3 font-semibold text-gray-600">Expired</th>
                <th class="p-3 font-semibold text-gray-600">Verification</th>
                {{-- <th class="p-3 font-semibold text-gray-600">Ownership</th> --}}
                <th class="p-3 font-semibold text-gray-600">Recommendation</th>
                <th class="p-3 font-semibold text-gray-600 text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($equipments as $eq)
            <tr class="border-b soft-border hover:bg-gray-50 transition">
                <td class="p-3">{{ $eq->area->nama_area ?? '-' }}</td>
                <td class="p-3 font-medium">
                    <div class="max-w-[200px] whitespace-normal break-words">{{ $eq->name }}</div>
                </td>
                <td class="p-3">{{ $eq->equipmentType->name ?? '-' }}</td>
                <td class="p-3">{{ $eq->location ?? '-' }}</td>
                <td class="p-3">{{ $eq->capacity }}</td>
                <td class="p-3">{{ $eq->total_items ?? 1 }}</td>
                <td class="p-3">
                    @if($eq->expired_date)
                        @php
                            $isExpired = $eq->expired_date->lt(today());
                            $isNearExpiry = !$isExpired && $eq->expired_date->lte(now()->addDays(30));
                        @endphp
                        <span class="inline-block px-2 py-1 rounded text-xs font-semibold
                            @if($isExpired) bg-red-100 text-red-700
                            @elseif($isNearExpiry) bg-yellow-100 text-yellow-700
                            @else text-gray-700 @endif">
                            {{ $eq->expired_date->format('d M Y') }}
                        </span>
                    @else
                        -
                    @endif
                </td>
                <td class="p-3">
                    <span class="status-badge 
                        @if($eq->status_verif == 'pending') status-pending
                        @elseif($eq->status_verif == 'verified') status-verified
                        @else status-revision @endif">
                        {{ ucfirst($eq->status_verif) }}
                    </span>
                </td>
                {{-- <td class="p-3 text-center">{{ $eq->status_kepemilikan ? '✔' : '✘' }}</td> --}}
                <td class="p-3">
                    @if($eq->rekomendasi === 'recommended')
                        <span class="text-green-600">Recommended</span>
                    @else
                        <span class="text-gray-400">-</span>
                    @endif
                </td>
                <td class="p-3 text-center">
                    <div class="flex items-center justify-center gap-2">
                        <a href="{{ route('hsrm.equipments.show', $eq) }}" class="text-gray-600 hover:text-gray-800" title="Detail">
                            <i class="fas fa-eye"></i>
                        </a>
                        @if(\App\Helpers\HsrmRole::canWrite() && (auth()->user()->canEditInArea($eq->area_id) || \App\Helpers\HsrmRole::isAdmin()))
                        <a href="{{ route('hsrm.equipments.edit', $eq) }}" class="text-blue-600 hover:text-blue-800" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        @endif
                        @if(\App\Helpers\HsrmRole::isAdmin())
                        <form action="{{ route('hsrm.equipments.destroy', $eq) }}" method="POST" onsubmit="return confirm('Delete this equipment? This action cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="p-6 text-center text-gray-500">No equipments found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- CARD VIEW (Mobile) --}}
<div class="md:hidden space-y-4">
    @forelse($equipments as $eq)
    <div class="bg-white rounded-xl soft-shadow border soft-border p-4">
        <div class="flex justify-between items-start mb-2">
            <div>
                <h4 class="font-semibold text-gray-800 text-lg">{{ $eq->name }}</h4>
                <span class="text-sm text-gray-500">{{ $eq->equipmentType->name ?? '-' }}</span>
            </div>
            <span class="status-badge 
                @if($eq->status_verif == 'pending') status-pending
                @elseif($eq->status_verif == 'verified') status-verified
                @else status-revision @endif">
                {{ ucfirst($eq->status_verif) }}
            </span>
        </div>

        <div class="grid grid-cols-2 gap-1 text-sm mt-2">
            <div class="col-span-2">
                <span class="text-gray-500">Area:</span>
                <span class="font-medium">{{ $eq->area->nama_area ?? '-' }}</span>
            </div>
            <div>
                <span class="text-gray-500">Location:</span>
                <span class="font-medium">{{ $eq->location ?? '-' }}</span>
            </div>
            <div>
                <span class="text-gray-500">Capacity:</span>
                <span class="font-medium">{{ $eq->capacity }}</span>
            </div>
            <div>
                <span class="text-gray-500">Total Items:</span>
                <span class="font-medium">{{ $eq->total_items ?? 1 }}</span>
            </div>
            <div>
                <span class="text-gray-500">Expired:</span>
                @if($eq->expired_date)
                    @php
                        $isExpired = $eq->expired_date->lt(today());
                        $isNearExpiry = !$isExpired && $eq->expired_date->lte(now()->addDays(30));
                    @endphp
                    <span class="font-medium inline-block px-2 py-0.5 rounded text-xs
                        @if($isExpired) bg-red-100 text-red-700
                        @elseif($isNearExpiry) bg-yellow-100 text-yellow-700
                        @else text-gray-800 @endif">
                        {{ $eq->expired_date->format('d M Y') }}
                    </span>
                @else
                    <span class="font-medium">-</span>
                @endif
            </div>
            {{-- Ownership disembunyikan
            <div>
                <span class="text-gray-500">Ownership:</span>
                <span class="font-medium">{{ $eq->status_kepemilikan ? '✔' : '✘' }}</span>
            </div>
            --}}
            <div class="col-span-2">
                <span class="text-gray-500">Recommendation:</span>
                <span class="font-medium">
                    @if($eq->rekomendasi === 'recommended')
                        <span class="text-green-600">Recommended</span>
                    @else
                        <span class="text-gray-400">-</span>
                    @endif
                </span>
            </div>
        </div>

        <div class="flex justify-end gap-3 mt-3 pt-2 border-t soft-border">
            <a href="{{ route('hsrm.equipments.show', $eq) }}" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50" title="Detail">
                <i class="fas fa-eye mr-1"></i> Detail
            </a>
            @if(\App\Helpers\HsrmRole::canWrite() && (auth()->user()->canEditInArea($eq->area_id) || \App\Helpers\HsrmRole::isAdmin()))
            <a href="{{ route('hsrm.equipments.edit', $eq) }}" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50" title="Edit">
                <i class="fas fa-edit mr-1"></i> Edit
            </a>
            @endif
            @if(\App\Helpers\HsrmRole::isAdmin())
            <form action="{{ route('hsrm.equipments.destroy', $eq) }}" method="POST" onsubmit="return confirm('Delete this equipment? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50" title="Delete">
                    <i class="fas fa-trash mr-1"></i> Delete
                </button>
            </form>
            @endif
        </div>
    </div>
    @empty
    <div class="bg-white rounded-xl soft-shadow border soft-border p-6 text-center text-gray-500">
        No equipments found.
    </div>
    @endforelse
</div>

{{-- 🔽 PAGINATION --}}
<div class="mt-6">
    {{ $equipments->appends(request()->query())->links() }}
</div>

@push('scripts')
<script>
    (function() {
        const nameInput = document.getElementById('area_name_filter');
        const idInput = document.getElementById('area_id_filter');
        const datalist = document.getElementById('area-datalist-eq');
        if (!nameInput || !idInput || !datalist) return;

        function syncAreaId() {
            const typed = nameInput.value.trim();
            if (typed === '') {
                idInput.value = '';
                return;
            }
            const match = Array.from(datalist.options).find(opt => opt.value === typed);
            idInput.value = match ? (match.dataset.id || '') : idInput.value;
        }

        nameInput.addEventListener('input', syncAreaId);
        nameInput.addEventListener('change', syncAreaId);
        nameInput.closest('form').addEventListener('submit', function() {
            const typed = nameInput.value.trim();
            const match = Array.from(datalist.options).find(opt => opt.value === typed);
            if (typed !== '' && !match) {
                idInput.value = '';
            }
        });
    })();
</script>
@endpush
@endsection