@extends('layouts.app_stock_sidebar')
@section('title', 'Ajukan Permintaan Antar Unit')
@section('content')
<div class="max-w-2xl">
    <h2 class="text-xl font-semibold mb-4">Ajukan Permintaan Antar Unit</h2>
    <form method="POST" action="{{ route('stock-ctl.antar-unit.store') }}" class="bg-white p-6 rounded-xl border">
        @csrf
        <div class="mb-4">
            <label>Barang</label>
            <select name="id_barang" id="id_barang" class="w-full border rounded-lg p-2" required>
                <option value="">Pilih Unit Tujuan dulu</option>
            </select>
            <p class="text-xs text-gray-500 mt-1">Daftar barang mengikuti katalog Unit Tujuan (unit yang mengirim).</p>
        </div>
        <div class="mb-4">
            <label>Jumlah</label>
            <div class="flex items-center gap-2">
                <input type="number" step="0.01" name="jumlah" id="jumlah" class="flex-1 border rounded-lg p-2" required>
                <span id="satuan_tampilan" class="text-sm text-gray-600 w-16 bg-gray-100 px-2 py-2 rounded-lg text-center">-</span>
            </div>
        </div>
        <div class="mb-4">
            <label>Unit Asal (Anda)</label>
            <input type="text" class="w-full border rounded-lg p-2 bg-gray-100" value="{{ \App\Models\BisnisUnit::find($userUnitId)->nama_bisnis_unit }}" disabled>
        </div>
        <div class="mb-4">
            <label>Unit Tujuan</label>
            <select name="id_bisnis_unit_tujuan" id="id_bisnis_unit_tujuan" class="w-full border rounded-lg p-2" required>
                <option value="">Pilih Unit Tujuan</option>
                @foreach($units->sortBy('nama_bisnis_unit') as $unit)
                    @if($unit->id_bisnis_unit != $userUnitId)
                    <option value="{{ $unit->id_bisnis_unit }}">{{ $unit->nama_bisnis_unit }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div class="mb-4">
            <label>Keterangan</label>
            <textarea name="keterangan" class="w-full border rounded-lg p-2" rows="3"></textarea>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('stock-ctl.antar-unit.index') }}" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</a>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Ajukan</button>
        </div>
    </form>
</div>

{{-- Tom Select: dropdown jadi bisa diketik/dicari --}}
<link href="https://cdnjs.cloudflare.com/ajax/libs/tom-select/2.3.1/css/tom-select.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/tom-select/2.3.1/js/tom-select.complete.min.js"></script>

@php
    // Disiapkan di sini (bukan di dalam @json) karena @json Blade memecah argumen
    // berdasarkan koma, sehingga array dengan banyak koma menyebabkan ParseError.
    $semuaBarangJs = $barang->map(fn ($b) => [
        'id' => (string) $b->id_barang,
        'text' => $b->kode_barang . ' - ' . $b->nama_barang,
        'satuan' => $b->satuan,
        'bu' => (string) $b->id_bisnis_unit,
    ])->values();
    $oldBarangJs = (string) old('id_barang');
@endphp
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Katalog barang per Bisnis Unit
    const semuaBarang = @json($semuaBarangJs);
    const oldBarang = @json($oldBarangJs);
    const satuanEl = document.getElementById('satuan_tampilan');

    // Barang: searchable, isinya mengikuti Unit Tujuan
    const barangTS = new TomSelect('#id_barang', {
        create: false,
        sortField: { field: "text", direction: "asc" },
        placeholder: 'Pilih Unit Tujuan dulu...'
    });
    barangTS.on('change', function (value) {
        const b = semuaBarang.find(x => x.id === String(value));
        satuanEl.textContent = b ? (b.satuan || '-') : '-';
    });

    function isiBarang(bu, pilih) {
        barangTS.clear(true);
        barangTS.clearOptions();
        satuanEl.textContent = '-';
        if (!bu) {
            barangTS.settings.placeholder = 'Pilih Unit Tujuan dulu...';
            return;
        }
        semuaBarang.filter(b => b.bu === String(bu)).forEach(b => {
            barangTS.addOption({ value: b.id, text: b.text });
        });
        barangTS.settings.placeholder = 'Ketik untuk mencari barang...';
        barangTS.refreshOptions(false);
        if (pilih) { barangTS.setValue(pilih); }
    }

    // Unit Tujuan: searchable juga
    const tujuanTS = new TomSelect('#id_bisnis_unit_tujuan', {
        create: false,
        sortField: { field: "text", direction: "asc" },
        placeholder: 'Ketik untuk mencari unit...',
        onChange: function (value) { isiBarang(value, null); }
    });
    if (tujuanTS.getValue()) { isiBarang(tujuanTS.getValue(), oldBarang); }
});
</script>
@endsection