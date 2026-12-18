@extends('layouts.app_car_drive_sidebar')
@section('title', $reimb->reimburse_no)

@section('content')
@php $fmt = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
<div class="mx-auto max-w-3xl px-1 sm:px-4 py-2">
    <a href="{{ route('drms.driver.reimbursements.index') }}" class="text-sm text-blue-600 hover:underline"><i class="fas fa-arrow-left"></i> Reimburse</a>

    <div class="flex flex-wrap items-start justify-between gap-3 mt-1 mb-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">{{ $reimb->reimburse_no }}</h1>
            <p class="text-sm text-gray-500">Diajukan {{ $reimb->submitted_at?->translatedFormat('d M Y, H:i') }}</p>
        </div>
        <span class="drv-chip {{ $reimb->status_chip }} text-sm">{{ $reimb->status_label }}</span>
    </div>

    @include('drms.drivers.reimbursements._steps', ['active' => $reimb->status === 'submitted' ? 2 : 3])
    @include('drms.partials.flash')

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-3 mb-4">
        <div class="drv-card p-4">
            <p class="text-xs text-gray-500">Diajukan</p>
            <p class="text-lg font-bold text-gray-800">{{ $fmt($reimb->total_claimed) }}</p>
            <p class="text-xs text-gray-400">{{ $reimb->items->count() }} item</p>
        </div>
        <div class="drv-card p-4">
            <p class="text-xs text-gray-500">Disetujui</p>
            @if($reimb->status === 'approved' || $reimb->status === 'rejected')
                <p class="text-lg font-bold {{ $reimb->status === 'approved' ? 'text-emerald-700' : 'text-rose-600' }}">{{ $fmt($reimb->total_approved ?? 0) }}</p>
                <p class="text-xs text-gray-400">
                    {{ $reimb->items->where('status', 'approved')->count() }} disetujui · {{ $reimb->items->where('status', 'rejected')->count() }} ditolak
                </p>
            @else
                <p class="text-lg font-bold text-gray-300">—</p>
                <p class="text-xs text-gray-400">Menunggu admin</p>
            @endif
        </div>
    </div>

    @if($reimb->reviewed_at)
        <div class="drv-card p-4 mb-4 text-sm">
            <p class="text-gray-600"><i class="fas fa-user-check text-gray-400"></i>
                Diperiksa oleh <b>{{ optional($reimb->reviewer)->name ?? '-' }}</b> · {{ $reimb->reviewed_at->translatedFormat('d M Y, H:i') }}</p>
            @if($reimb->admin_notes)
                <p class="mt-1 text-gray-700">Catatan admin: {{ $reimb->admin_notes }}</p>
            @endif
            @if($reimb->items->where('status', 'rejected')->count())
                <p class="mt-1 text-xs text-rose-600">Item yang ditolak tidak dicantumkan di PDF.</p>
            @endif
        </div>
    @endif

    @if($reimb->notes)
        <div class="drv-card p-4 mb-4 text-sm text-gray-700"><span class="text-gray-500">Catatan Anda:</span> {{ $reimb->notes }}</div>
    @endif

    @include('drms.reimbursements._items', ['reimb' => $reimb, 'reviewable' => false])

    <div class="flex flex-wrap justify-end gap-2 mt-2">
        @if($reimb->isPending())
            <form action="{{ route('drms.driver.reimbursements.cancel', $reimb->id) }}" method="POST"
                  onsubmit="return confirm('Batalkan pengajuan ini? Item-nya kembali ke daftar belum diklaim dan bisa diajukan ulang.')">
                @csrf
                <button type="submit" class="drv-btn bg-gray-100 text-gray-700 hover:bg-gray-200"><i class="fas fa-rotate-left"></i> Batalkan Pengajuan</button>
            </form>
        @endif
        @if($reimb->canPrint())
            <a href="{{ route('drms.driver.reimbursements.pdf', $reimb->id) }}" class="drv-btn bg-rose-600 text-white hover:bg-rose-700">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
        @endif
    </div>
</div>
@endsection
