@extends('layouts.app_car_drive_sidebar')
@section('title', 'Ajukan Reimburse')

@section('content')
@php
    $fmt = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $expenseIcon = fn ($cat) => \App\Models\Drms\ExpenseReport::INPUT_CATEGORIES[$cat]['icon'] ?? 'fa-gas-pump';
    $oldExp = collect(old('expense_ids'))->map(fn ($v) => (int) $v)->all();
    $oldFuel = collect(old('fuel_ids'))->map(fn ($v) => (int) $v)->all();
    $hasOld = old('_token') !== null;
@endphp
<div class="mx-auto max-w-3xl px-1 sm:px-4 py-2">
    <a href="{{ route('drms.driver.reimbursements.index') }}" class="text-sm text-blue-600 hover:underline"><i class="fas fa-arrow-left"></i> Reimburse</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-1 mb-4">Ajukan Reimburse</h1>

    @include('drms.drivers.reimbursements._steps', ['active' => 2])
    @include('drms.partials.flash')

    {{-- Filter tanggal --}}
    <form method="GET" class="drv-card p-3 mb-4 flex flex-wrap items-end gap-2">
        <label class="text-xs text-gray-500">Dari
            <input type="date" min="{{ $since }}" name="from" value="{{ $from }}" class="block mt-0.5 border rounded-lg px-2 py-1.5 text-sm text-gray-800">
        </label>
        <label class="text-xs text-gray-500">Sampai
            <input type="date" min="{{ $since }}" name="to" value="{{ $to }}" class="block mt-0.5 border rounded-lg px-2 py-1.5 text-sm text-gray-800">
        </label>
        <button class="drv-btn bg-gray-100 text-gray-700 hover:bg-gray-200"><i class="fas fa-filter"></i> Tampilkan</button>
        @if($from || $to)
            <a href="{{ route('drms.driver.reimbursements.create') }}" class="text-xs text-gray-500 hover:underline px-1 py-2">Reset</a>
        @endif
        @if($since)
            <p class="w-full text-[11px] text-gray-400">Reimburse berlaku mulai {{ \Carbon\Carbon::parse($since)->translatedFormat('d M Y') }}. Pengeluaran &amp; BBM sebelum tanggal itu tidak bisa diajukan.</p>
        @endif
    </form>

    @if($expenses->isEmpty() && $fuels->isEmpty())
        <div class="drv-card px-4 py-10 text-center text-gray-500">
            <i class="fas fa-inbox text-3xl text-gray-300 mb-2"></i>
            <p>Tidak ada item yang belum diklaim{{ ($from || $to) ? ' pada rentang ini' : '' }}.</p>
            <div class="flex justify-center gap-4 mt-3 text-sm font-semibold">
                <a href="{{ route('drms.driver.expenses.create') }}" class="text-blue-600 hover:underline">+ Catat pengeluaran</a>
                <a href="{{ route(config('ocr.driver_default', true) ? 'drms.ocr_fuel_logs.create' : 'drms.fuel-logs.create') }}" class="text-blue-600 hover:underline">+ Isi BBM/Charger</a>
            </div>
        </div>
    @else
    <form action="{{ route('drms.driver.reimbursements.store') }}" method="POST" id="claimForm">
        @csrf

        <div class="flex items-center justify-between mb-2 px-1">
            <p class="text-sm text-gray-600">Centang item yang mau diajukan.</p>
            <label class="flex items-center gap-2 text-sm font-semibold text-blue-700 cursor-pointer">
                <input type="checkbox" id="checkAll" class="w-4 h-4 accent-blue-600" checked> Pilih semua
            </label>
        </div>

        {{-- A. Pengeluaran --}}
        @if($expenses->isNotEmpty())
        <div class="drv-card mb-4 overflow-hidden">
            <div class="px-4 py-2.5 bg-gray-50 border-b flex items-center justify-between">
                <p class="font-semibold text-gray-700 text-sm"><i class="fas fa-receipt text-gray-400 mr-1"></i> Pengeluaran ({{ $expenses->count() }})</p>
                <p class="text-xs text-gray-500">{{ $fmt($expenses->sum('amount')) }}</p>
            </div>
            <ul class="divide-y">
                @foreach($expenses as $e)
                    <li>
                        <label class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-blue-50/40">
                            <input type="checkbox" name="expense_ids[]" value="{{ $e->id }}" data-amount="{{ (float) $e->amount }}"
                                   class="item-check mt-1 w-4 h-4 accent-blue-600" {{ !$hasOld || in_array($e->id, $oldExp, true) ? 'checked' : '' }}>
                            <span class="drv-ico bg-slate-50 text-slate-600"><i class="fas {{ $expenseIcon($e->category) }}"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-gray-800">{{ $e->category_label }}
                                    @if($e->description)<span class="font-normal text-gray-500">· {{ $e->description }}</span>@endif
                                </span>
                                <span class="block text-xs text-gray-500">
                                    {{ $e->report_date->translatedFormat('d M Y') }}
                                    @if($e->request) · #{{ $e->request->request_no }} @endif
                                    @if($e->receipt_file) · <i class="fas fa-image"></i> struk @endif
                                </span>
                            </span>
                            <span class="text-sm font-bold text-gray-800 whitespace-nowrap">{{ $fmt($e->amount) }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- B. BBM / Charging dari Fuel Log --}}
        @if($fuels->isNotEmpty())
        <div class="drv-card mb-4 overflow-hidden">
            <div class="px-4 py-2.5 bg-gray-50 border-b flex items-center justify-between">
                <p class="font-semibold text-gray-700 text-sm"><i class="fas fa-gas-pump text-gray-400 mr-1"></i> BBM / Charging ({{ $fuels->count() }})</p>
                <p class="text-xs text-gray-500">{{ $fmt($fuels->sum('total_cost')) }}</p>
            </div>
            <ul class="divide-y">
                @foreach($fuels as $f)
                    @php $isEv = strcasecmp((string) optional($f->vehicle)->fuel_type, 'Listrik') === 0; @endphp
                    <li>
                        <label class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-blue-50/40">
                            <input type="checkbox" name="fuel_ids[]" value="{{ $f->id }}" data-amount="{{ (float) $f->total_cost }}"
                                   class="item-check mt-1 w-4 h-4 accent-blue-600" {{ !$hasOld || in_array($f->id, $oldFuel, true) ? 'checked' : '' }}>
                            <span class="drv-ico {{ $isEv ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                                <i class="fas {{ $isEv ? 'fa-charging-station' : 'fa-gas-pump' }}"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-gray-800">{{ $isEv ? 'Charging' : 'BBM' }}
                                    <span class="font-normal text-gray-500">· {{ optional($f->vehicle)->plate_number ?? '-' }}</span>
                                </span>
                                <span class="block text-xs text-gray-500">
                                    {{ $f->filling_date->translatedFormat('d M Y') }}
                                    · {{ rtrim(rtrim(number_format((float) $f->fuel_liters, 2, ',', '.'), '0'), ',') }} {{ $isEv ? 'kWh' : 'L' }}
                                    @if(!$f->is_verified) · <span class="text-amber-600">belum diverifikasi</span> @endif
                                </span>
                            </span>
                            <span class="text-sm font-bold text-gray-800 whitespace-nowrap">{{ $fmt($f->total_cost) }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="drv-card p-4 mb-4">
            <label for="notes" class="block text-sm font-semibold text-gray-700 mb-1">Catatan untuk admin <span class="font-normal text-gray-400">(opsional)</span></label>
            <textarea name="notes" id="notes" rows="2" maxlength="1000" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="sticky bottom-0 z-10 -mx-1 sm:mx-0">
            <div class="drv-card p-3 flex items-center justify-between gap-3 shadow-lg">
                <div>
                    <p class="text-xs text-gray-500"><span id="selCount">0</span> item dipilih</p>
                    <p class="text-lg font-bold text-emerald-700" id="selTotal">Rp 0</p>
                </div>
                <button type="submit" id="btnSubmit" class="drv-btn bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-50">
                    <i class="fas fa-paper-plane"></i> Ajukan
                </button>
            </div>
        </div>
    </form>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('claimForm');
    if (!form) return;
    const checks = Array.from(form.querySelectorAll('.item-check'));
    const all = document.getElementById('checkAll');

    function recalc() {
        const sel = checks.filter(c => c.checked);
        const total = sel.reduce((s, c) => s + (parseFloat(c.dataset.amount) || 0), 0);
        document.getElementById('selCount').textContent = sel.length;
        document.getElementById('selTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
        document.getElementById('btnSubmit').disabled = sel.length === 0;
        all.checked = sel.length === checks.length;
        all.indeterminate = sel.length > 0 && sel.length < checks.length;
    }
    checks.forEach(c => c.addEventListener('change', recalc));
    all.addEventListener('change', () => { checks.forEach(c => c.checked = all.checked); recalc(); });

    form.addEventListener('submit', function (e) {
        const n = checks.filter(c => c.checked).length;
        if (!confirm(`Ajukan ${n} item sebesar ${document.getElementById('selTotal').textContent}?\nItem yang diajukan tidak bisa diubah lagi.`)) {
            e.preventDefault();
            return;
        }
        document.getElementById('btnSubmit').disabled = true;
    });
    recalc();
});
</script>
@endsection
