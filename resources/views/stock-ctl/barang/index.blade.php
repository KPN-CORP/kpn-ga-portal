@extends('layouts.app_stock_sidebar')
@section('title', 'Master Barang')

@section('content')
@include('partials.drawer')
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="barangModal()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h2 class="text-xl font-semibold text-gray-800">Master Barang</h2>
        <button @click="openCreateModal()" 
                class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">
            + Tambah Barang
        </button>
    </div>

    {{-- Filter/Search --}}
    <div class="bg-white border rounded-xl p-4">
        <form method="GET" class="flex flex-wrap gap-2 sm:gap-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode/nama barang" 
                   class="w-full sm:w-auto sm:flex-1 min-w-0 border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            @if($units->isNotEmpty())
            <select name="id_bisnis_unit" class="w-full sm:w-auto min-w-0 border rounded-lg px-3 py-2 text-sm">
                <option value="">Semua BU</option>
                @foreach($units as $u)
                    <option value="{{ $u->id_bisnis_unit }}" {{ request('id_bisnis_unit') == $u->id_bisnis_unit ? 'selected' : '' }}>{{ $u->nama_bisnis_unit }}</option>
                @endforeach
                <option value="kosong" {{ request('id_bisnis_unit') === 'kosong' ? 'selected' : '' }}>Belum ada BU</option>
            </select>
            @endif
            <button type="submit" class="flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">Cari</button>
            <a href="{{ route('stock-ctl.barang.index') }}" class="flex-1 sm:flex-none inline-flex items-center justify-center px-4 py-2 rounded-lg text-sm bg-gray-200 hover:bg-gray-300 text-gray-700">Reset</a>
        </form>
    </div>

    {{-- Tabel --}}
    <div class="bg-white border rounded-xl overflow-x-auto">
        <table data-server class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    @if($units->isNotEmpty())<th data-sort="unit" class="px-4 py-3 text-left">Bisnis Unit</th>@endif
                    <th class="px-4 py-3 text-left">Foto</th>
                    <th data-sort="kode" class="px-4 py-3 text-left">Kode</th>
                    <th data-sort="nama" class="px-4 py-3 text-left">Nama Barang</th>
                    <th data-sort="satuan" class="px-4 py-3 text-left">Satuan</th>
                    <th data-sort="harga" class="px-4 py-3 text-left">Harga</th>
                    <th data-sort="deskripsi" class="px-4 py-3 text-left">Deskripsi</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($barang as $item)
                <tr class="hover:bg-gray-50">
                    @if($units->isNotEmpty())<td class="px-4 py-3">{{ $item->bisnisUnit->nama_bisnis_unit ?? 'Belum ada BU' }}</td>@endif
                    <td class="px-4 py-3">
                        @if($item->gambar_url)
                            <img src="{{ $item->gambar_url }}" alt="{{ $item->nama_barang }}" loading="lazy"
                                 class="h-12 w-12 rounded-lg object-cover bg-gray-100">
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-amber-50 text-amber-700 whitespace-nowrap">Belum ada foto</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $item->kode_barang }}</td>
                    <td class="px-4 py-3">{{ $item->nama_barang }}</td>
                    <td class="px-4 py-3">{{ $item->satuan ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->harga ? number_format($item->harga, 0, ',', '.') : '-' }}</td>
                    <td class="px-4 py-3">{{ $item->deskripsi ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <button @click="openEditModal({{ $item->toJson() }})" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold mr-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Edit</button>
                        <form action="{{ route('stock-ctl.barang.destroy', $item->id_barang) }}" method="POST" class="inline" onsubmit="return confirm('Hapus barang? Riwayat permintaan dan transaksi barang ini tetap tersimpan.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="{{ $units->isNotEmpty() ? 8 : 7 }}" class="py-10 text-center text-gray-500">Belum ada data barang</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($barang->hasPages())
        <div class="mt-4">{{ $barang->links() }}</div>
    @endif

    {{-- Modal Create --}}
    <div x-show="createModalOpen" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 pd" x-cloak>
        <div class="bg-white rounded-lg p-6 w-full max-w-md pd-box">
            <h3 class="text-lg font-semibold mb-4">Tambah Barang</h3>
            <form method="POST" action="{{ route('stock-ctl.barang.store') }}" enctype="multipart/form-data">
                @csrf
                @include('stock-ctl.barang._form', ['barang' => null])
                <div class="flex justify-end gap-2 mt-4">
                    <button data-pd-close type="button" @click="createModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit --}}
    <div x-show="editModalOpen" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 pd" x-cloak>
        <div class="bg-white rounded-lg p-6 w-full max-w-md pd-box">
            <h3 class="text-lg font-semibold mb-4">Edit Barang</h3>
            <form method="POST" :action="'{{ url('stock-ctl/barang') }}/' + editedItem.id_barang" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @if($units->isNotEmpty())
                <div class="mb-4" x-show="!editedItem.id_bisnis_unit">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Bisnis Unit (barang ini belum punya BU)</label>
                    <select name="id_bisnis_unit" :disabled="!!editedItem.id_bisnis_unit"
                            class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Bisnis Unit</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id_bisnis_unit }}">{{ $u->nama_bisnis_unit }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Kode Barang</label>
                    <input type="text" name="kode_barang" x-model="editedItem.kode_barang" 
                           class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Nama Barang</label>
                    <input type="text" name="nama_barang" x-model="editedItem.nama_barang" 
                           class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Satuan</label>
                    <select name="satuan" x-model="editedItem.satuan"
                        class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">

                        <option value="">Pilih satuan</option>
                        <option value="Pcs">Pcs</option>
                        <option value="Unit">Unit</option>
                        <option value="Box">Box</option>
                        <option value="Pack">Pack</option>
                        <option value="Set">Set</option>
                        <option value="Lusin">Lusin</option>
                        <option value="Rim">Rim</option>
                        <option value="Kg">Kg</option>
                        <option value="Gram">Gram</option>
                        <option value="Liter">Liter</option>
                        <option value="Meter">Meter</option>
                        <option value="Roll">Roll</option>
                        <option value="Galon">Galon</option>
                        <option value="Botol">Botol</option>
                        <option value="Tube">Tube</option>

                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Harga</label>
                    <input type="number" step="any" name="harga" x-model="editedItem.harga" 
                           class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" x-model="editedItem.deskripsi" 
                              class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Foto Barang (opsional)</label>
                    <div class="flex items-center gap-3">
                        <div class="h-16 w-16 rounded-lg bg-gray-100 text-gray-300 flex items-center justify-center overflow-hidden shrink-0">
                            <template x-if="previewBaru || (editedItem.gambar_url && !hapusGambar)">
                                <img :src="previewBaru || editedItem.gambar_url" class="h-full w-full object-cover" alt="Foto barang">
                            </template>
                            <template x-if="!previewBaru && (!editedItem.gambar_url || hapusGambar)">
                                <span class="text-xs">Foto</span>
                            </template>
                        </div>
                        <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp"
                               @change="previewBaru = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                               class="text-xs text-gray-600 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-medium hover:file:bg-blue-100">
                    </div>
                    <label class="inline-flex items-center gap-2 mt-2 text-xs text-gray-600" x-show="editedItem.gambar_url && !previewBaru">
                        <input type="checkbox" name="hapus_gambar" value="1" x-model="hapusGambar" class="rounded border-gray-300">
                        Hapus foto saat ini
                    </label>
                    <p class="text-xs text-gray-500 mt-1">JPG, PNG, atau WebP, maksimal 2 MB. Foto dikecilkan otomatis.</p>
                </div>
                <div class="flex justify-end gap-2 mt-4">
                    <button data-pd-close type="button" @click="editModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function barangModal() {
    return {
        createModalOpen: false,
        editModalOpen: false,
        editedItem: {},
        previewBaru: null,
        hapusGambar: false,
        openCreateModal() {
            this.createModalOpen = true;
        },
        openEditModal(item) {
            this.editedItem = item;
            this.previewBaru = null;
            this.hapusGambar = false;
            this.editModalOpen = true;
        }
    }
}
</script>
@endpush
@endsection