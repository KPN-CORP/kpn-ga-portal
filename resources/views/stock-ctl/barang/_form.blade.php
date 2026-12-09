@if(isset($units) && $units->isNotEmpty())
<div class="mb-4">
    <label class="block text-sm font-medium text-gray-600 mb-1">Bisnis Unit</label>
    <select name="id_bisnis_unit" required
            class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
        <option value="">Pilih Bisnis Unit</option>
        @foreach($units as $u)
            <option value="{{ $u->id_bisnis_unit }}" {{ old('id_bisnis_unit') == $u->id_bisnis_unit ? 'selected' : '' }}>{{ $u->nama_bisnis_unit }}</option>
        @endforeach
    </select>
</div>
@endif

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-600 mb-1">Kode Barang</label>
    <input type="text" name="kode_barang" value="{{ old('kode_barang', $barang->kode_barang ?? '') }}" 
           class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" required>
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-600 mb-1">Nama Barang</label>
    <input type="text" name="nama_barang" value="{{ old('nama_barang', $barang->nama_barang ?? '') }}" 
           class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" required>
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-600 mb-1">Satuan</label>
    <select name="satuan" 
        class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">

        <option value="">Pilih satuan</option>
        <option value="pcs" {{ old('satuan', $barang->satuan ?? '') == 'pcs' ? 'selected' : '' }}>Pcs</option>
        <option value="unit" {{ old('satuan', $barang->satuan ?? '') == 'unit' ? 'selected' : '' }}>Unit</option>
        <option value="box" {{ old('satuan', $barang->satuan ?? '') == 'box' ? 'selected' : '' }}>Box</option>
        <option value="pack" {{ old('satuan', $barang->satuan ?? '') == 'pack' ? 'selected' : '' }}>Pack</option>
        <option value="set" {{ old('satuan', $barang->satuan ?? '') == 'set' ? 'selected' : '' }}>Set</option>
        <option value="lusin" {{ old('satuan', $barang->satuan ?? '') == 'lusin' ? 'selected' : '' }}>Lusin</option>
        <option value="rim" {{ old('satuan', $barang->satuan ?? '') == 'rim' ? 'selected' : '' }}>Rim</option>
        <option value="kg" {{ old('satuan', $barang->satuan ?? '') == 'kg' ? 'selected' : '' }}>Kg</option>
        <option value="gram" {{ old('satuan', $barang->satuan ?? '') == 'gram' ? 'selected' : '' }}>Gram</option>
        <option value="liter" {{ old('satuan', $barang->satuan ?? '') == 'liter' ? 'selected' : '' }}>Liter</option>
        <option value="meter" {{ old('satuan', $barang->satuan ?? '') == 'meter' ? 'selected' : '' }}>Meter</option>
        <option value="roll" {{ old('satuan', $barang->satuan ?? '') == 'roll' ? 'selected' : '' }}>Roll</option>
        <option value="galon" {{ old('satuan', $barang->satuan ?? '') == 'galon' ? 'selected' : '' }}>Galon</option>
        <option value="botol" {{ old('satuan', $barang->satuan ?? '') == 'botol' ? 'selected' : '' }}>Botol</option>
        <option value="tube" {{ old('satuan', $barang->satuan ?? '') == 'tube' ? 'selected' : '' }}>Tube</option>

    </select>
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-600 mb-1">Harga</label>
    <input type="number" step="any" name="harga" value="{{ old('harga', $barang->harga ?? '') }}" 
           class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-600 mb-1">Deskripsi</label>
    <textarea name="deskripsi" rows="3" 
        class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">{{ old('deskripsi', $barang->deskripsi ?? '') }}</textarea>
</div>

<div class="mb-4" x-data="{ preview: null }">
    <label class="block text-sm font-medium text-gray-600 mb-1">Foto Barang (opsional)</label>
    <div class="flex items-center gap-3">
        <div class="h-16 w-16 rounded-lg bg-gray-100 text-gray-300 flex items-center justify-center overflow-hidden shrink-0">
            <template x-if="preview"><img :src="preview" class="h-full w-full object-cover" alt="Pratinjau foto"></template>
            <template x-if="!preview"><span class="text-xs">Foto</span></template>
        </div>
        <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp"
               @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
               class="text-xs text-gray-600 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-medium hover:file:bg-blue-100">
    </div>
    <p class="text-xs text-gray-500 mt-1">JPG, PNG, atau WebP, maksimal 2 MB. Foto dikecilkan otomatis.</p>
    @error('gambar') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
</div>
