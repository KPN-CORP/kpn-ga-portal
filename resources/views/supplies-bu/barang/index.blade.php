@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Master Barang')

@section('content')
@include('partials.drawer')
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="{ item: null }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h2 class="text-xl font-semibold text-gray-800">Master Barang</h2>
        @if($unitKelola->isNotEmpty())
        <button type="button" @click="item = { satuan: '', id_bisnis_unit: '{{ $unitKelola->first()->id_bisnis_unit }}' }"
                class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">+ Tambah Barang</button>
        @endif
    </div>
    @include('supplies-bu._pesan')

    <div class="bg-white border rounded-xl p-4">
        <form method="GET" class="flex flex-wrap gap-2 sm:gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode/nama barang"
                   class="w-full sm:w-auto sm:flex-1 min-w-0 border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            @if($units->count() > 1)
            <select name="id_bisnis_unit" class="w-full sm:w-auto min-w-0 border rounded-lg px-3 py-2 text-sm">
                <option value="">Semua BU</option>
                @foreach($units as $u)<option value="{{ $u->id_bisnis_unit }}" @selected(request('id_bisnis_unit') == $u->id_bisnis_unit)>{{ $u->nama_bisnis_unit }}</option>@endforeach
            </select>
            @endif
            <button type="submit" class="flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Cari</button>
            <a href="{{ route('supplies-bu.barang.index') }}" class="flex-1 sm:flex-none inline-flex items-center justify-center px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
        </form>
    </div>

    <div class="bg-white border rounded-xl overflow-x-auto">
        <table data-server class="w-full text-sm min-w-[768px]">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th data-sort="unit" class="px-4 py-3 text-left">Bisnis Unit</th>
                    <th class="px-4 py-3 text-left">Foto</th>
                    <th data-sort="kode" class="px-4 py-3 text-left">Kode</th>
                    <th data-sort="nama" class="px-4 py-3 text-left">Nama Barang</th>
                    <th data-sort="satuan" class="px-4 py-3 text-left">Satuan</th>
                    <th data-sort="harga" class="px-4 py-3 text-left">Harga</th>
                    <th class="px-4 py-3 text-left">Deskripsi</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($barang as $b)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">{{ $b->bisnisUnit->nama_bisnis_unit ?? '-' }}</td>
                    <td class="px-4 py-3">
                        @if($b->gambar_url)
                            <img src="{{ $b->gambar_url }}" alt="{{ $b->nama_barang }}" loading="lazy" class="h-12 w-12 rounded-lg object-cover bg-gray-100">
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-amber-50 text-amber-700 whitespace-nowrap">Belum ada foto</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $b->kode_barang }}</td>
                    <td class="px-4 py-3">{{ $b->nama_barang }}</td>
                    <td class="px-4 py-3">{{ $b->satuan ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $b->harga > 0 ? number_format($b->harga, 0, ',', '.') : '-' }}</td>
                    <td class="px-4 py-3">{{ $b->deskripsi ?? '-' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if($akses->kelolaUnit($b->id_bisnis_unit))
                        <button type="button" @click="item = {{ Js::from($b->only(['id', 'kode_barang', 'nama_barang', 'satuan', 'deskripsi', 'gambar_url']) + ['harga' => (float) $b->harga]) }}"
                                class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold mr-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Edit</button>
                        <form action="{{ route('supplies-bu.barang.destroy', $b->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus barang? Riwayat permintaan dan transaksinya tetap tersimpan.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50">Hapus</button>
                        </form>
                        @else - @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="py-10 text-center text-gray-500">Belum ada data barang</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($barang->hasPages())<div class="mt-4">{{ $barang->links() }}</div>@endif

    @if($unitKelola->isNotEmpty())
    <div x-show="item" style="display:none" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 pd" x-cloak>
        <div class="bg-white rounded-lg p-6 w-full max-w-md pd-box">
            <h3 class="text-lg font-semibold mb-4" x-text="item?.id ? 'Edit Barang' : 'Tambah Barang'"></h3>
            <template x-if="item">
            <form method="POST" enctype="multipart/form-data" :action="'{{ url('supplies-bu/barang') }}' + (item.id ? '/' + item.id : '')">
                @csrf
                <template x-if="item.id"><input type="hidden" name="_method" value="PUT"></template>
                <template x-if="!item.id">
                    <div class="mb-4">
                        <label for="b_unit" class="block text-sm font-medium text-gray-600 mb-1">Bisnis Unit</label>
                        <select id="b_unit" name="id_bisnis_unit" required class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                            @foreach($unitKelola as $u)<option value="{{ $u->id_bisnis_unit }}">{{ $u->nama_bisnis_unit }}</option>@endforeach
                        </select>
                    </div>
                </template>
                <div class="mb-4">
                    <label for="b_kode" class="block text-sm font-medium text-gray-600 mb-1">Kode Barang</label>
                    <input type="text" id="b_kode" name="kode_barang" maxlength="50" x-model="item.kode_barang" required class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="b_nama" class="block text-sm font-medium text-gray-600 mb-1">Nama Barang</label>
                    <input type="text" id="b_nama" name="nama_barang" maxlength="200" x-model="item.nama_barang" required class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="b_satuan" class="block text-sm font-medium text-gray-600 mb-1">Satuan</label>
                    <select id="b_satuan" name="satuan" x-model="item.satuan" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih satuan</option>
                        @foreach(\App\Models\SuppliesBu\Barang::SATUAN as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-4">
                    <label for="b_harga" class="block text-sm font-medium text-gray-600 mb-1">Harga</label>
                    <input type="number" id="b_harga" name="harga" step="any" min="0" x-model="item.harga" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="b_deskripsi" class="block text-sm font-medium text-gray-600 mb-1">Deskripsi</label>
                    <textarea id="b_deskripsi" name="deskripsi" rows="3" x-model="item.deskripsi" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="mb-4" x-data="{ baru: null }">
                    <label for="b_foto" class="block text-sm font-medium text-gray-600 mb-1">Foto Barang (opsional)</label>
                    <div class="flex items-center gap-3">
                        <div class="h-16 w-16 rounded-lg bg-gray-100 text-gray-300 flex items-center justify-center overflow-hidden shrink-0">
                            <template x-if="baru || item.gambar_url"><img :src="baru || item.gambar_url" class="h-full w-full object-cover" alt="Foto barang"></template>
                            <template x-if="!baru && !item.gambar_url"><span class="text-xs">Foto</span></template>
                        </div>
                        <input type="file" id="b_foto" name="gambar" accept="image/jpeg,image/png,image/webp"
                               @change="baru = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                               class="text-xs text-gray-600 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-medium hover:file:bg-blue-100">
                    </div>
                    <label class="inline-flex items-center gap-2 mt-2 text-xs text-gray-600" x-show="item.gambar_url && !baru">
                        <input type="checkbox" name="hapus_gambar" value="1" class="rounded border-gray-300"> Hapus foto saat ini
                    </label>
                    <p class="text-xs text-gray-500 mt-1">JPG, PNG, atau WebP, maksimal 2 MB.</p>
                </div>
                <div class="flex justify-end gap-2 mt-4">
                    <button data-pd-close type="button" @click="item = null" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Simpan</button>
                </div>
            </form>
            </template>
        </div>
    </div>
    @endif
</div>
@endsection
