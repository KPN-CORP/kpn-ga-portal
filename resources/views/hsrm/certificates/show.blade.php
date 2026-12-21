@extends('layouts.hsrm-app')

@section('title', 'Certificate Detail')
@section('page-title', 'Certificate Detail')

@section('content')
@include('hsrm.partials.revision-banner', ['record' => $cert])
<div class="max-w-3xl mx-auto bg-white p-6 rounded-lg shadow-sm border">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold">{{ $cert->employee_name }}</h2>
        <span class="status-badge 
            @if($cert->status_verif == 'pending') status-pending
            @elseif($cert->status_verif == 'verified') status-verified
            @else status-revision @endif">
            {{ ucfirst($cert->status_verif) }}
        </span>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="text-sm text-gray-500">Certificate Number</label>
            <p class="font-medium">{{ $cert->nik }}</p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Issuing Authority</label>
            <p class="font-medium">{{ $cert->instansi_pengurusan ?? '-' }}</p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Certificate Type</label>
            <p class="font-medium">{{ $cert->certificateType->name ?? '-' }}</p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Area</label>
            <p class="font-medium">{{ $cert->area->nama_area ?? '-' }}</p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Business Unit</label>
            <p class="font-medium">{{ $cert->businessUnit->nama_bisnis_unit ?? '-' }}</p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Expired Date</label>
            @if($cert->expired_date)
                @php
                    $isExpired = $cert->expired_date->lt(today());
                    $isNearExpiry = !$isExpired && $cert->expired_date->lte(now()->addDays(30));
                @endphp
                <p class="font-medium">
                    <span class="inline-block px-2 py-1 rounded text-sm
                        @if($isExpired) bg-red-100 text-red-700
                        @elseif($isNearExpiry) bg-yellow-100 text-yellow-700
                        @else text-gray-800 @endif">
                        {{ $cert->expired_date->format('d M Y') }}
                    </span>
                </p>
            @else
                <p class="font-medium">-</p>
            @endif
        </div>
        <div>
            <label class="text-sm text-gray-500">Verification Status</label>
            <p class="font-medium">
                <span class="status-badge 
                    @if($cert->status_verif == 'pending') status-pending
                    @elseif($cert->status_verif == 'verified') status-verified
                    @else status-revision @endif">
                    {{ ucfirst($cert->status_verif) }}
                </span>
            </p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Ownership Status</label>
            <p class="font-medium">{{ $cert->status_kepemilikan ? '✔ Checked' : '✘ Unchecked' }}</p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Recommendation</label>
            <p class="font-medium">
                @if($cert->rekomendasi === 'recommended')
                    <span class="text-green-600">Recommended</span>
                @else
                    <span class="text-gray-400">-</span>
                @endif
            </p>
        </div>
        <div>
            <label class="text-sm text-gray-500">PIC</label>
            <p class="font-medium">{{ $cert->pic->name ?? '-' }}</p>
        </div>
        <div class="col-span-2">
            <label class="text-sm text-gray-500">Notes</label>
            <p class="font-medium">{{ $cert->notes ?? '-' }}</p>
        </div>

        {{-- MAIN ATTACHMENT --}}
        <div class="col-span-2">
            <label class="text-sm text-gray-500">Attachment</label>
            @php
                $mainPath = $cert->attachment_path;
                $mainExists = $mainPath && app(\App\Services\FileCacheService::class)->tersedia('public', $mainPath);
            @endphp
            @if($mainExists)
                <a href="{{ route('hsrm.file.download', ['type' => 'certificate', 'id' => $cert->id]) }}" 
                   target="_blank" 
                   class="text-blue-600 hover:underline inline-flex items-center gap-1">
                    <i class="fas fa-eye"></i> View File ({{ basename($mainPath) }})
                </a>
            @else
                <span class="text-gray-400">-</span>
            @endif
        </div>

        {{-- ATTACHMENT LAMA (sebelum update, menunggu approval) --}}
        @php
            $prevPath = null;
            if ($cert->hasPendingUpdate()) {
                $prevPath = (($cert->previous_data ?? [])['attachment_path'] ?? null);
            }
            $showPrev = $prevPath
                && $prevPath !== $cert->attachment_path
                && app(\App\Services\FileCacheService::class)->tersedia('public', $prevPath);
        @endphp
        @if($showPrev)
        <div class="col-span-2">
            <label class="text-sm text-gray-500">Previous Attachment (before update, awaiting approval)</label>
            <a href="{{ route('hsrm.file.download', ['type' => 'certificate', 'id' => $cert->id, 'old_index' => 'previous']) }}"
               target="_blank"
               class="text-orange-600 hover:underline inline-flex items-center gap-1">
                <i class="fas fa-history"></i> View Previous Attachment ({{ basename($prevPath) }})
            </a>
        </div>
        @endif

        {{-- OLD ATTACHMENTS (Archived) --}}
        @if($cert->old_attachments && count($cert->old_attachments) > 0)
        <div class="col-span-2 mt-4">
            <label class="text-sm text-gray-500">Previous Versions (Archived)</label>
            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach($cert->old_attachments as $index => $old)
                    @php
                        $oldPath = $old['path'] ?? null;
                        $oldExists = $oldPath && app(\App\Services\FileCacheService::class)->tersedia('public', $oldPath);
                    @endphp
                    <li>
                        @if($oldExists)
                            <a href="{{ route('hsrm.file.download', ['type' => 'certificate', 'id' => $cert->id, 'old_index' => $index]) }}" 
                               target="_blank" 
                               class="text-blue-600 hover:underline">
                                {{ $old['original_name'] ?? basename($oldPath) }}
                            </a>
                        @else
                            <span class="text-gray-400">{{ $old['original_name'] ?? 'File not found' }}</span>
                        @endif
                        <span class="text-xs text-gray-400">(archived: {{ $old['archived_at'] ?? '-' }})</span>
                    </li>
                @endforeach
            </ul>
        </div>
        @endif

        <div>
            <label class="text-sm text-gray-500">Created By</label>
            <p class="font-medium">{{ $cert->creator->name ?? '-' }}</p>
        </div>
        <div>
            <label class="text-sm text-gray-500">Approved By</label>
            <p class="font-medium">{{ $cert->approver->name ?? '-' }}</p>
        </div>
    </div>

    <div class="mt-6 flex gap-3">
        <a href="{{ route('hsrm.certificates.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
        @if(\App\Helpers\HsrmRole::canWrite() && (auth()->user()->canEditInArea($cert->area_id) || \App\Helpers\HsrmRole::isAdmin()))
            <a href="{{ route('hsrm.certificates.edit', $cert) }}" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fas fa-edit mr-1"></i> Edit
            </a>
        @endif
    </div>
</div>
@include('hsrm.partials.history', ['logs' => $logs])
@endsection
