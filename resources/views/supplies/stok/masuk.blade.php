@extends('layouts.app_supplies_sidebar')
@section('title', 'Barang Masuk (Tambah Stok)')
@section('content')
<div class="max-w-2xl">
    <h2 class="text-xl font-semibold mb-4">Barang Masuk (Tambah Stok)</h2>
    <div class="bg-white border rounded-xl p-6">
        <form method="POST" action="{{ route('supplies.stok.masuk.store') }}" id="formStokMasuk">
            @csrf
            <div class="mb-4" x-data="{
                index: 0,
                item: { id_barang: {{ Js::from(old('id_barang', '')) }} },
                barangList: {{ Js::from($barang->map(fn($b) => ['id' => $b->id, 'nama' => $b->nama_barang, 'kode' => $b->kode_barang, 'satuan' => $b->satuan, 'stok' => (float) $b->stok_sum_jumlah])) }},
                cari(id) { return this.barangList.find(b => b.id == id); },
                label(b) { return b ? b.kode + ' - ' + b.nama + ' (stok ' + Number(b.stok).toLocaleString('id-ID') + ' ' + (b.satuan || '') + ')' : ''; },
                boleh(b) { return true; },
                saring(q) {
                    const kata = q.toLowerCase().split(/\s+/).filter(Boolean);
                    return this.barangList.filter(b => kata.every(k => (b.kode + ' ' + b.nama).toLowerCase().includes(k)));
                }
            }">
                <label>Barang</label>
                @include('supplies._pilih_barang', ['nama' => "'id_barang'"])
            </div>
            <div class="mb-4"><label>Jumlah</label><input type="number" step="0.01" name="jumlah" class="w-full border rounded-lg p-2" required></div>
            <div class="mb-4"><label>Nomor Referensi (Faktur)</label><input type="text" name="no_ref" class="w-full border rounded-lg p-2"></div>
            <div class="mb-4"><label>Keterangan</label><textarea name="keterangan" rows="3" class="w-full border rounded-lg p-2"></textarea></div>
            <div class="flex justify-end gap-2"><a href="{{ route('supplies.stok.index') }}" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</a><button type="submit" id="btnSimpanStokMasuk" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Simpan</button></div>
        </form>
    </div>
</div>
<script>
    document.getElementById('formStokMasuk').addEventListener('submit', function(e) {
        var btn = document.getElementById('btnSimpanStokMasuk');
        if (btn.dataset.submitted === '1') {
            e.preventDefault();
            return;
        }
        btn.dataset.submitted = '1';
        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-not-allowed');
        btn.textContent = 'Menyimpan...';
    });
</script>
@endsection