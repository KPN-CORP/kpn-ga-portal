@extends('layouts.app_car_drive_sidebar')
@section('title', 'Reimburse')

@section('content')
<div class="mx-auto max-w-4xl px-1 sm:px-4 py-2">
    <div class="drv-page-head mb-4">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-blue-100 text-xs uppercase tracking-wider">Biaya & Reimburse</p>
                <h1 class="text-2xl sm:text-3xl font-bold">Pengajuan Reimburse</h1>
                <p class="text-blue-100 text-sm mt-1">Ajukan pengeluaran + BBM/Charging yang belum diklaim, lalu unduh PDF-nya.</p>
            </div>
            <a href="{{ route('drms.driver.reimbursements.create') }}" class="drv-btn bg-emerald-600 text-white hover:bg-emerald-700">
                <i class="fas fa-paper-plane"></i> Ajukan Baru
            </a>
        </div>
    </div>

    @include('drms.drivers.reimbursements._steps', ['active' => 2])
    @include('drms.partials.flash')

    <div class="drv-card p-4 mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs text-gray-500">Siap diajukan</p>
            <p class="text-xl font-bold text-gray-800">Rp {{ number_format($summary['total'], 0, ',', '.') }}
                <span class="text-sm font-normal text-gray-500">&middot; {{ $summary['count'] }} item</span></p>
        </div>
        <a href="{{ route('drms.driver.expenses.create') }}" class="text-sm font-semibold text-blue-600 hover:underline">+ Catat pengeluaran</a>
    </div>

    <div class="flex flex-wrap gap-2 mb-3 text-sm">
        <a href="{{ route('drms.driver.reimbursements.index') }}"
           class="px-3 py-1.5 rounded-lg font-medium {{ !$status ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600' }}">Semua</a>
        @foreach(\App\Models\Drms\Reimbursement::STATUSES as $key => $label)
            <a href="{{ route('drms.driver.reimbursements.index', ['status' => $key]) }}"
               class="px-3 py-1.5 rounded-lg font-medium {{ $status === $key ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="space-y-2">
        @forelse($list as $r)
            <a href="{{ route('drms.driver.reimbursements.show', $r->id) }}" class="drv-card p-4 flex items-center justify-between gap-3 hover:shadow-lg transition">
                <div class="min-w-0">
                    <p class="font-semibold text-gray-800">{{ $r->reimburse_no }}
                        <span class="drv-chip {{ $r->status_chip }} ml-1">{{ $r->status_label }}</span>
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ $r->items_count }} item
                        @if($r->period_start) &middot; {{ $r->period_start->format('d M') }} – {{ $r->period_end->format('d M Y') }} @endif
                        &middot; diajukan {{ $r->submitted_at?->translatedFormat('d M Y') }}
                    </p>
                </div>
                <div class="text-right shrink-0">
                    @if($r->status === 'approved')
                        <p class="font-bold text-emerald-700">Rp {{ number_format($r->total_approved, 0, ',', '.') }}</p>
                        @if((float) $r->total_approved !== (float) $r->total_claimed)
                            <p class="text-[11px] text-gray-400 line-through">Rp {{ number_format($r->total_claimed, 0, ',', '.') }}</p>
                        @endif
                    @else
                        <p class="font-bold text-gray-800">Rp {{ number_format($r->total_claimed, 0, ',', '.') }}</p>
                    @endif
                </div>
            </a>
        @empty
            <div class="drv-card px-4 py-10 text-center text-gray-500">
                <i class="fas fa-file-invoice-dollar text-3xl text-gray-300 mb-2"></i>
                <p>Belum ada pengajuan reimburse.</p>
            </div>
        @endforelse
    </div>

    @if($list->hasPages())
        <div class="mt-4">{{ $list->links() }}</div>
    @endif
</div>
@endsection
