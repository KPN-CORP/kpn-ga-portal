@extends('layouts.app_car_sidebar')
@section('title', 'Reimburse Driver')

@section('content')
@php
    $fmt = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $tabs = ['submitted' => 'Perlu diperiksa', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'all' => 'Semua'];
    $q = request()->except(['status', 'page']);
@endphp
<div class="container mx-auto max-w-5xl px-4 py-6 text-sm text-gray-800">
    <div class="mb-4">
        <h1 class="text-2xl font-bold">Reimburse Driver</h1>
        <p class="text-xs text-gray-500 mt-1">
            {{ $isSuper ? 'Semua Business Unit' : 'Driver di Business Unit Anda' }} · periksa per item, item ditolak otomatis keluar dari PDF
        </p>
    </div>

    @include('drms.partials.flash')

    {{-- Tab status --}}
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach($tabs as $key => $label)
            @php $n = $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0); @endphp
            <a href="{{ route('drms.admin.reimbursements.index', array_merge($q, ['status' => $key])) }}"
               class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg font-medium border {{ $status === $key ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50' }}">
                {{ $label }}
                <span class="text-xs rounded-full px-1.5 {{ $status === $key ? 'bg-white/20' : ($key === 'submitted' && $n ? 'bg-amber-100 text-amber-700' : 'bg-gray-100') }}">{{ $n }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" class="bg-white p-4 rounded-lg shadow-sm border mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
        <input type="hidden" name="status" value="{{ $status }}">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Bulan diajukan</label>
            <select name="month" class="w-full border rounded-lg px-3 py-2 text-sm">
                <option value="all" {{ $month === 'all' ? 'selected' : '' }}>Semua bulan</option>
                @foreach(collect(range(0, 11))->map(fn($i) => now()->startOfMonth()->subMonths($i)->format('Y-m')) as $opt)
                    <option value="{{ $opt }}" {{ $month === $opt ? 'selected' : '' }}>{{ \Carbon\Carbon::createFromFormat('Y-m', $opt)->translatedFormat('F Y') }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Driver</label>
            <select name="driver_id" class="w-full border rounded-lg px-3 py-2 text-sm">
                <option value="">Semua driver</option>
                @foreach($driverOptions as $d)
                    <option value="{{ $d->id }}" {{ (string) request('driver_id') === (string) $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        @if($isSuper)
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Business Unit</label>
            <select name="bu" class="w-full border rounded-lg px-3 py-2 text-sm">
                <option value="">Semua BU</option>
                @foreach($businessUnits as $bu)
                    <option value="{{ $bu->id_bisnis_unit }}" {{ (string) request('bu') === (string) $bu->id_bisnis_unit ? 'selected' : '' }}>{{ $bu->nama_bisnis_unit }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">No. pengajuan</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="RMB-..." class="w-full border rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold"><i class="fas fa-filter"></i> Terapkan</button>
            <a href="{{ route('drms.admin.reimbursements.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-semibold">Reset</a>
        </div>
    </form>

    <div class="bg-white rounded-lg shadow-sm border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">No. Pengajuan</th>
                        <th class="px-4 py-3 text-left">Driver</th>
                        <th class="px-4 py-3 text-left">Periode</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($list as $r)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('drms.admin.reimbursements.show', $r->id) }}" class="font-semibold text-blue-700 hover:underline">{{ $r->reimburse_no }}</a>
                                <p class="text-xs text-gray-400">{{ $r->submitted_at?->translatedFormat('d M Y H:i') }}</p>
                            </td>
                            <td class="px-4 py-3">
                                {{ optional($r->driver)->name ?? '-' }}
                                @if($isSuper)<p class="text-xs text-gray-400">{{ optional($r->businessUnit)->nama_bisnis_unit ?? '-' }}</p>@endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                {{ $r->period_start?->format('d M') }} – {{ $r->period_end?->format('d M Y') }}
                                <p class="text-gray-400">{{ $r->items_count }} item</p>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($r->status === 'approved')
                                    <span class="font-bold text-emerald-700">{{ $fmt($r->total_approved) }}</span>
                                    @if((float) $r->total_approved !== (float) $r->total_claimed)
                                        <p class="text-xs text-gray-400 line-through">{{ $fmt($r->total_claimed) }}</p>
                                    @endif
                                @else
                                    <span class="font-bold">{{ $fmt($r->total_claimed) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $r->status_chip }}">{{ $r->status_label }}</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('drms.admin.reimbursements.show', $r->id) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold {{ $r->isPending() ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                    {{ $r->isPending() ? 'Periksa' : 'Detail' }}
                                </a>
                                @if($r->canPrint())
                                    <a href="{{ route('drms.admin.reimbursements.pdf', $r->id) }}" class="inline-flex items-center gap-1 px-2 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-800" title="Download PDF">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">Tidak ada pengajuan pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($list->hasPages())
        <div class="mt-4">{{ $list->links() }}</div>
    @endif
</div>
@endsection
