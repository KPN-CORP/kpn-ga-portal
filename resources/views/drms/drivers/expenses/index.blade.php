@extends('layouts.app_car_drive_sidebar')
@section('title', 'Pengeluaran')

@section('content')
@php
    $catIcon = fn ($cat) => \App\Models\Drms\ExpenseReport::INPUT_CATEGORIES[$cat]['icon'] ?? 'fa-gas-pump';
@endphp
<div class="mx-auto max-w-4xl px-1 sm:px-4 py-2">
    <div class="drv-page-head mb-4">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-blue-100 text-xs uppercase tracking-wider">Biaya & Reimburse</p>
                <h1 class="text-2xl sm:text-3xl font-bold">Pengeluaran</h1>
                <p class="text-blue-100 text-sm mt-1">Catat tol, parkir, cuci mobil, dan biaya lain. BBM/Charging tidak perlu dicatat di sini.</p>
            </div>
            <a href="{{ route('drms.driver.expenses.create') }}" class="drv-btn bg-blue-600 text-white hover:bg-blue-700">
                <i class="fas fa-plus"></i> Catat Pengeluaran
            </a>
        </div>
    </div>

    @include('drms.drivers.reimbursements._steps', ['active' => 1])
    @include('drms.partials.flash')

    {{-- Ringkasan siap diajukan (pengeluaran + BBM/Charging) --}}
    <div class="drv-card p-4 mb-4 flex flex-wrap items-center justify-between gap-3 {{ $summary['count'] ? 'ring-2 ring-blue-100' : '' }}">
        <div class="flex items-center gap-3">
            <span class="drv-ico bg-blue-50 text-blue-600 !w-11 !h-11"><i class="fas fa-wallet"></i></span>
            <div>
                <p class="text-xs text-gray-500">Belum diklaim (termasuk BBM/Charging)</p>
                <p class="text-xl font-bold text-gray-800">Rp {{ number_format($summary['total'], 0, ',', '.') }}
                    <span class="text-sm font-normal text-gray-500">&middot; {{ $summary['count'] }} item</span>
                </p>
            </div>
        </div>
        @if($summary['count'])
            <a href="{{ route('drms.driver.reimbursements.create') }}" class="drv-btn bg-emerald-600 text-white hover:bg-emerald-700">
                <i class="fas fa-paper-plane"></i> Ajukan Reimburse
            </a>
        @endif
    </div>

    {{-- Tab + filter bulan --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div class="inline-flex bg-gray-100 rounded-xl p-1 text-sm">
            @foreach(['unclaimed' => 'Belum diklaim', 'claimed' => 'Sudah diajukan', 'all' => 'Semua'] as $key => $label)
                <a href="{{ route('drms.driver.expenses.index', ['tab' => $key, 'month' => $month]) }}"
                   class="px-3 py-1.5 rounded-lg font-medium {{ $tab === $key ? 'bg-white shadow text-blue-700' : 'text-gray-500 hover:text-gray-700' }}">{{ $label }}</a>
            @endforeach
        </div>
        <form method="GET" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <select name="month" onchange="this.form.submit()" class="border rounded-lg px-3 py-1.5 text-sm">
                <option value="all" {{ $month === 'all' ? 'selected' : '' }}>Semua bulan</option>
                @foreach(collect(range(0, 11))->map(fn($i) => now()->startOfMonth()->subMonths($i)->format('Y-m')) as $opt)
                    <option value="{{ $opt }}" {{ $month === $opt ? 'selected' : '' }}>
                        {{ \Carbon\Carbon::createFromFormat('Y-m', $opt)->translatedFormat('F Y') }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="space-y-2">
        @forelse($items as $e)
            @php $claim = $e->claimItem; $reimb = optional($claim)->reimbursement; @endphp
            <div class="drv-card p-3 sm:p-4 flex items-start gap-3">
                <span class="drv-ico bg-slate-50 text-slate-600 !w-10 !h-10"><i class="fas {{ $catIcon($e->category) }}"></i></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-start justify-between gap-x-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-800">{{ $e->category_label }}
                                @if($e->description)<span class="font-normal text-gray-500">&middot; {{ $e->description }}</span>@endif
                            </p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ $e->report_date->translatedFormat('d M Y') }}
                                @if($e->request)
                                    &middot; <i class="fas fa-route"></i> #{{ $e->request->request_no }} {{ $e->request->destination }}
                                @else
                                    &middot; Tanpa perjalanan
                                @endif
                                @if($e->receipt_file)
                                    &middot; <a href="{{ route('drms.private.image.viewer', $e->receipt_file) }}" target="_blank" class="text-blue-600 hover:underline"><i class="fas fa-image"></i> Struk</a>
                                @endif
                            </p>
                        </div>
                        <p class="font-bold text-gray-800 whitespace-nowrap">Rp {{ number_format($e->amount, 0, ',', '.') }}</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
                        @if(!$claim && $e->is_legacy)
                            <span class="drv-chip bg-gray-100 text-gray-500"><i class="fas fa-box-archive"></i> Data lama · hanya lihat</span>
                        @elseif(!$claim)
                            <span class="drv-chip bg-blue-50 text-blue-700"><i class="fas fa-hourglass-start"></i> Belum diklaim</span>
                            <div class="flex items-center gap-3 text-xs font-semibold">
                                <a href="{{ route('drms.driver.expenses.edit', $e->id) }}" class="text-blue-600 hover:text-blue-800"><i class="fas fa-pen"></i> Edit</a>
                                <form action="{{ route('drms.driver.expenses.destroy', $e->id) }}" method="POST" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800"><i class="fas fa-trash"></i> Hapus</button>
                                </form>
                            </div>
                        @else
                            @php
                                $chip = $claim->status === 'rejected' ? ['bg-rose-50 text-rose-700', 'fa-circle-xmark', 'Ditolak']
                                    : ($claim->status === 'approved' ? ['bg-emerald-50 text-emerald-700', 'fa-circle-check', 'Disetujui']
                                    : ['bg-amber-50 text-amber-700', 'fa-clock', 'Diajukan']);
                            @endphp
                            <span class="drv-chip {{ $chip[0] }}"><i class="fas {{ $chip[1] }}"></i> {{ $chip[2] }}</span>
                            @if($reimb)
                                <a href="{{ route('drms.driver.reimbursements.show', $reimb->id) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $reimb->reimburse_no }} <i class="fas fa-chevron-right text-[10px]"></i>
                                </a>
                            @endif
                        @endif
                    </div>
                    @if($claim && $claim->status === 'rejected' && $claim->reject_reason)
                        <p class="text-xs text-rose-600 mt-1">Alasan: {{ $claim->reject_reason }}</p>
                    @endif
                </div>
            </div>
        @empty
            <div class="drv-card px-4 py-10 text-center text-gray-500">
                <i class="fas fa-receipt text-3xl text-gray-300 mb-2"></i>
                <p>{{ $tab === 'unclaimed' ? 'Tidak ada pengeluaran yang belum diklaim.' : 'Belum ada pengeluaran.' }}</p>
                <a href="{{ route('drms.driver.expenses.create') }}" class="inline-block mt-3 text-sm font-semibold text-blue-600 hover:underline">+ Catat pengeluaran</a>
            </div>
        @endforelse
    </div>

    @if($items->hasPages())
        <div class="mt-4">{{ $items->links() }}</div>
    @endif
</div>
@endsection
