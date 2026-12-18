@extends('layouts.app_car_sidebar')
@section('title', $reimb->reimburse_no)

@section('content')
@php $fmt = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
<div class="container mx-auto max-w-4xl px-4 py-6 text-sm text-gray-800">
    <a href="{{ route('drms.admin.reimbursements.index') }}" class="text-blue-600 hover:underline"><i class="fas fa-arrow-left"></i> Reimburse Driver</a>

    <div class="flex flex-wrap items-start justify-between gap-3 mt-1 mb-4">
        <div>
            <h1 class="text-2xl font-bold">{{ $reimb->reimburse_no }}</h1>
            <p class="text-gray-500">
                {{ optional($reimb->driver)->name ?? '-' }}
                · {{ optional($reimb->businessUnit)->nama_bisnis_unit ?? '-' }}
                · diajukan {{ $reimb->submitted_at?->translatedFormat('d M Y H:i') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold {{ $reimb->status_chip }}">{{ $reimb->status_label }}</span>
            @if($reimb->canPrint())
                <a href="{{ route('drms.admin.reimbursements.pdf', $reimb->id) }}" class="inline-flex items-center gap-1 bg-rose-600 hover:bg-rose-700 text-white px-3 py-1.5 rounded-lg font-semibold">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>
            @endif
        </div>
    </div>

    @include('drms.partials.flash')

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-4">
        <div class="bg-white border rounded-2xl p-4">
            <p class="text-xs text-gray-500">Diajukan</p>
            <p class="text-lg font-bold">{{ $fmt($reimb->total_claimed) }}</p>
            <p class="text-xs text-gray-400">{{ $reimb->items->count() }} item</p>
        </div>
        <div class="bg-white border rounded-2xl p-4">
            <p class="text-xs text-gray-500">Disetujui</p>
            <p class="text-lg font-bold {{ $reimb->isPending() ? 'text-gray-300' : 'text-emerald-700' }}" id="approvedTotal">
                {{ $reimb->isPending() ? $fmt($reimb->total_claimed) : $fmt($reimb->total_approved ?? 0) }}
            </p>
            <p class="text-xs text-gray-400">{{ $reimb->isPending() ? 'perkiraan sesuai pilihan' : $reimb->items->where('status', 'approved')->count() . ' item' }}</p>
        </div>
        <div class="bg-white border rounded-2xl p-4 col-span-2 sm:col-span-1">
            <p class="text-xs text-gray-500">Periode</p>
            <p class="font-semibold">{{ $reimb->period_start?->format('d M Y') }} – {{ $reimb->period_end?->format('d M Y') }}</p>
        </div>
    </div>

    @if($reimb->notes)
        <div class="bg-blue-50 border border-blue-100 rounded-xl px-4 py-3 mb-4"><span class="text-gray-500">Catatan driver:</span> {{ $reimb->notes }}</div>
    @endif

    @if($reimb->isPending())
        <form action="{{ route('drms.admin.reimbursements.review', $reimb->id) }}" method="POST" id="reviewForm">
            @csrf
            <div class="flex items-center justify-between mb-2">
                <p class="text-gray-600">Semua item default <b>Setujui</b>. Pilih <b>Tolak</b> + alasan untuk item yang tidak valid.</p>
            </div>

            @include('drms.reimbursements._items', ['reimb' => $reimb, 'reviewable' => true])

            <div class="bg-white border rounded-2xl p-4 mb-4">
                <label for="admin_notes" class="block font-semibold text-gray-700 mb-1">Catatan admin <span class="font-normal text-gray-400">(opsional)</span></label>
                <textarea name="admin_notes" id="admin_notes" rows="2" maxlength="1000" class="w-full border rounded-lg px-3 py-2">{{ old('admin_notes') }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-semibold">
                    <i class="fas fa-check-double"></i> Simpan Keputusan
                </button>
            </div>
        </form>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('reviewForm');
            const amounts = @json($reimb->items->mapWithKeys(fn ($i) => [$i->id => (float) $i->amount]));
            const out = document.getElementById('approvedTotal');
            function recalc() {
                let total = 0, rejected = 0;
                Object.keys(amounts).forEach(function (id) {
                    const sel = form.querySelector(`input[name="decisions[${id}][status]"]:checked`);
                    if (sel && sel.value === 'approved') total += amounts[id]; else rejected++;
                });
                out.textContent = 'Rp ' + total.toLocaleString('id-ID');
                out.classList.toggle('text-gray-300', false);
                out.classList.toggle('text-emerald-700', true);
                return rejected;
            }
            form.addEventListener('change', recalc);
            form.addEventListener('submit', function (e) {
                const rejected = recalc();
                const msg = rejected
                    ? `${rejected} item akan DITOLAK dan tidak dicetak di PDF. Simpan keputusan?`
                    : 'Setujui semua item?';
                if (!confirm(msg)) e.preventDefault();
            });
            recalc();
        });
        </script>
    @else
        @if($reimb->reviewed_at)
            <div class="bg-white border rounded-2xl px-4 py-3 mb-4">
                <p class="text-gray-600"><i class="fas fa-user-check text-gray-400"></i>
                    Diperiksa oleh <b>{{ optional($reimb->reviewer)->name ?? '-' }}</b> · {{ $reimb->reviewed_at->translatedFormat('d M Y H:i') }}</p>
                @if($reimb->admin_notes)<p class="mt-1">Catatan admin: {{ $reimb->admin_notes }}</p>@endif
            </div>
        @endif
        @include('drms.reimbursements._items', ['reimb' => $reimb, 'reviewable' => false])
    @endif
</div>
@endsection
