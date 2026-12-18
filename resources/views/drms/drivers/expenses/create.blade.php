@extends('layouts.app_car_drive_sidebar')
@section('title', 'Catat Pengeluaran')

@section('content')
@php $cats = \App\Models\Drms\ExpenseReport::INPUT_CATEGORIES; @endphp
<div class="mx-auto max-w-3xl px-1 sm:px-4 py-2">
    <div class="flex items-center justify-between gap-3 mb-4">
        <div>
            <a href="{{ route('drms.driver.expenses.index') }}" class="text-sm text-blue-600 hover:underline"><i class="fas fa-arrow-left"></i> Pengeluaran</a>
            <h1 class="text-2xl font-bold text-gray-800 mt-1">Catat Pengeluaran</h1>
        </div>
    </div>

    <div class="flex items-start gap-2 bg-blue-50 border border-blue-100 text-blue-900 px-4 py-3 rounded-xl mb-4 text-sm">
        <i class="fas fa-circle-info mt-0.5"></i>
        <p><b>BBM / Charging tidak perlu dicatat di sini.</b> Isi lewat menu <b>BBM/Charger</b>, nanti otomatis muncul saat mengajukan reimburse.</p>
    </div>

    @include('drms.partials.flash')

    <form action="{{ route('drms.driver.expenses.store') }}" method="POST" enctype="multipart/form-data" id="expenseForm">
        @csrf

        <div class="drv-card p-4 mb-4">
            <label for="request_id" class="block text-sm font-semibold text-gray-700 mb-1">Perjalanan <span class="font-normal text-gray-400">(opsional)</span></label>
            <select name="request_id" id="request_id" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                <option value="">Tanpa perjalanan</option>
                @foreach($trips as $r)
                    <option value="{{ $r->id }}" {{ (string) old('request_id', $selectedTrip) === (string) $r->id ? 'selected' : '' }}>
                        #{{ $r->request_no }} · {{ \Carbon\Carbon::parse($r->usage_date)->format('d M Y') }} · {{ $r->destination }}
                    </option>
                @endforeach
            </select>
            <p class="text-xs text-gray-400 mt-1">Berlaku untuk semua baris di bawah. Perjalanan {{ 60 }} hari terakhir.</p>
        </div>

        {{-- Tombol cepat per kategori --}}
        <div class="drv-card p-4 mb-3">
            <p class="text-sm font-semibold text-gray-700 mb-2">Tambah baris</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($cats as $key => $c)
                    <button type="button" data-add="{{ $key }}"
                            class="flex items-center justify-center gap-2 border border-blue-100 bg-blue-50/50 hover:bg-blue-50 text-blue-700 rounded-xl py-2.5 text-sm font-semibold">
                        <i class="fas {{ $c['icon'] }}"></i> {{ $c['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div id="rows" class="space-y-3 mb-4"></div>
        <p id="emptyHint" class="text-center text-sm text-gray-400 py-6">Pilih kategori di atas untuk menambah pengeluaran.</p>

        <div class="sticky bottom-0 z-10 -mx-1 sm:mx-0">
            <div class="drv-card p-3 flex items-center justify-between gap-3 shadow-lg">
                <div>
                    <p class="text-xs text-gray-500"><span id="rowCount">0</span> baris</p>
                    <p class="text-lg font-bold text-blue-700" id="grandTotal">Rp 0</p>
                </div>
                <button type="submit" id="btnSubmit" class="drv-btn bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50" disabled>
                    <i class="fas fa-floppy-disk"></i> Simpan
                </button>
            </div>
        </div>
    </form>
</div>

<template id="rowTpl">
    <div class="expense-row drv-card p-3 sm:p-4">
        <div class="flex items-center justify-between mb-3">
            <select class="row-category border rounded-lg px-2 py-1.5 text-sm font-semibold text-gray-700">
                @foreach($cats as $key => $c)
                    <option value="{{ $key }}">{{ $c['label'] }}</option>
                @endforeach
            </select>
            <button type="button" class="btn-remove text-gray-400 hover:text-rose-600 px-2" title="Hapus baris"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <label class="text-xs text-gray-500">Tanggal
                <input type="date" min="{{ \App\Services\Drms\ReimbursementService::claimableSince() }}" class="row-date mt-0.5 w-full border rounded-lg px-2 py-2 text-sm text-gray-800" max="{{ now()->format('Y-m-d') }}" value="{{ now()->format('Y-m-d') }}" required>
            </label>
            <label class="text-xs text-gray-500">Nominal (Rp)
                <input type="text" inputmode="numeric" class="row-amount-view mt-0.5 w-full border rounded-lg px-2 py-2 text-sm text-gray-800 font-semibold" placeholder="0" required>
                <input type="hidden" class="row-amount">
            </label>
            <label class="col-span-2 text-xs text-gray-500"><span class="desc-label">Keterangan (opsional)</span>
                <input type="text" maxlength="255" class="row-desc mt-0.5 w-full border rounded-lg px-2 py-2 text-sm text-gray-800" placeholder="mis. Tol Cikampek">
            </label>
            <label class="col-span-2 text-xs text-gray-500">Foto struk (opsional)
                <input type="file" accept="image/*" class="row-receipt mt-0.5 block w-full text-sm text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gray-100 file:text-gray-700">
            </label>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = document.getElementById('rows');
    const tpl = document.getElementById('rowTpl');
    const fmt = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    function renumber() {
        const list = rows.querySelectorAll('.expense-row');
        list.forEach(function (row, i) {
            row.querySelector('.row-category').name = `items[${i}][category]`;
            row.querySelector('.row-date').name = `items[${i}][date]`;
            row.querySelector('.row-amount').name = `items[${i}][amount]`;
            row.querySelector('.row-desc').name = `items[${i}][description]`;
            row.querySelector('.row-receipt').name = `items[${i}][receipt]`;
        });
        let total = 0;
        rows.querySelectorAll('.row-amount').forEach(i => total += parseFloat(i.value) || 0);
        document.getElementById('grandTotal').textContent = fmt(total);
        document.getElementById('rowCount').textContent = list.length;
        document.getElementById('emptyHint').style.display = list.length ? 'none' : 'block';
        document.getElementById('btnSubmit').disabled = list.length === 0;
    }

    function syncDesc(row) {
        const isOther = row.querySelector('.row-category').value === 'lainnya';
        const desc = row.querySelector('.row-desc');
        desc.required = isOther;
        desc.placeholder = isOther ? 'Wajib, mis. tambal ban' : 'mis. Tol Cikampek';
        row.querySelector('.desc-label').textContent = isOther ? 'Keterangan (wajib)' : 'Keterangan (opsional)';
    }

    function addRow(category, values) {
        const node = tpl.content.firstElementChild.cloneNode(true);
        node.querySelector('.row-category').value = category;
        if (values) {
            node.querySelector('.row-date').value = values.date || node.querySelector('.row-date').value;
            node.querySelector('.row-amount').value = values.amount || '';
            node.querySelector('.row-amount-view').value = values.amount ? Number(values.amount).toLocaleString('id-ID') : '';
            node.querySelector('.row-desc').value = values.description || '';
        }
        rows.appendChild(node);
        syncDesc(node);
        renumber();
        if (!values) node.querySelector('.row-amount-view').focus();
    }

    document.querySelectorAll('[data-add]').forEach(b => b.addEventListener('click', () => addRow(b.dataset.add)));

    rows.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remove');
        if (btn) { btn.closest('.expense-row').remove(); renumber(); }
    });
    rows.addEventListener('change', function (e) {
        if (e.target.classList.contains('row-category')) syncDesc(e.target.closest('.expense-row'));
    });
    // Nominal tampil dengan pemisah ribuan, nilai asli disimpan di input hidden.
    rows.addEventListener('input', function (e) {
        if (!e.target.classList.contains('row-amount-view')) return;
        const digits = e.target.value.replace(/\D/g, '');
        e.target.value = digits ? Number(digits).toLocaleString('id-ID') : '';
        e.target.closest('.expense-row').querySelector('.row-amount').value = digits;
        renumber();
    });

    // Kembalikan isian kalau validasi server gagal (foto perlu dipilih ulang).
    const old = @json(old('items', []));
    const oldList = Array.isArray(old) ? old : Object.values(old);
    if (oldList.length) {
        oldList.forEach(v => addRow(v.category || 'toll', v));
    } else {
        addRow('toll');
    }
});
</script>
@endsection
