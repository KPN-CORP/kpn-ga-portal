{{-- Dipakai form Tambah dan Edit. $barang hanya ada saat Edit. --}}
@php
    $barang ??= null;
    $satuanPilihan = ['pcs', 'unit', 'box', 'pack', 'set', 'lusin', 'rim', 'kg', 'gram', 'liter', 'meter', 'roll', 'galon', 'botol'];
    $satuan = old('satuan', $barang?->satuan);
    if ($satuan && !in_array($satuan, $satuanPilihan, true)) {
        $satuanPilihan[] = $satuan; // satuan lama di luar daftar tidak boleh hilang saat disimpan
    }
@endphp
<div class="mb-4">
    <label for="kode_barang">Kode Barang</label>
    <input type="text" id="kode_barang" name="kode_barang" maxlength="50" value="{{ old('kode_barang', $barang?->kode_barang) }}" class="w-full border rounded-lg p-2" required>
</div>
<div class="mb-4">
    <label for="nama_barang">Nama Barang</label>
    <input type="text" id="nama_barang" name="nama_barang" maxlength="200" value="{{ old('nama_barang', $barang?->nama_barang) }}" class="w-full border rounded-lg p-2" required>
</div>
<div class="mb-4">
    <label for="satuan">Satuan</label>
    <select id="satuan" name="satuan" class="w-full border rounded-lg p-2">
        <option value="">Pilih</option>
        @foreach($satuanPilihan as $s)
        <option value="{{ $s }}" @selected($satuan === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
</div>
<div class="mb-4">
    <label for="harga">Harga (Rp)</label>
    <input type="number" id="harga" step="0.01" min="0" name="harga" value="{{ old('harga', $barang ? (float) $barang->harga : 0) }}" class="w-full border rounded-lg p-2">
    <p class="text-xs text-gray-500 mt-1">Kosong dianggap 0.</p>
</div>
<div class="mb-4">
    <label for="lokasi_rak">Area Simpan</label>
    <input type="text" id="lokasi_rak" name="lokasi_rak" maxlength="100" value="{{ old('lokasi_rak', $barang?->lokasi_rak) }}" class="w-full border rounded-lg p-2">
</div>
<div class="mb-4">
    <label for="stok_minimum">Stok Minimum</label>
    <input type="number" id="stok_minimum" step="0.01" min="0" name="stok_minimum" value="{{ old('stok_minimum', $barang ? (float) $barang->stok_minimum : 0) }}" class="w-full border rounded-lg p-2">
    <p class="text-xs text-gray-500 mt-1">Kosong dianggap 0.</p>
</div>
<div class="mb-4">
    <label for="deskripsi">Deskripsi</label>
    <textarea id="deskripsi" name="deskripsi" rows="3" class="w-full border rounded-lg p-2">{{ old('deskripsi', $barang?->deskripsi) }}</textarea>
</div>
