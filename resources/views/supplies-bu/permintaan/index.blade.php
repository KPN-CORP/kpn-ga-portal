@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Permintaan Saya')

@section('content')
@include('partials.drawer')
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="permintaanModal()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 px-2 sm:px-0">
        <div>
            <h2 class="text-lg sm:text-xl font-semibold text-gray-800">Permintaan Saya</h2>
            @if($area)
                <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">Area {{ $area }}</span>
            @endif
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            @unless($halangan)
            <button @click="openCreateModal()"
                    class="flex-1 sm:flex-none inline-flex items-center justify-center px-3 sm:px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition">
                + Buat Permintaan
            </button>
            @endunless
            <x-tombol-filter :nama="['search','dari','sampai']" class="flex-1 sm:flex-none" />
        </div>
    </div>
    @include('supplies-bu._pesan')
    @if($halangan)
        <div class="px-4 py-3 rounded-lg bg-amber-50 text-amber-700 text-sm">{{ $halangan }}</div>
    @endif

    @php
        $tabs = [];
        foreach (\App\Models\SuppliesBu\Permintaan::STATUS as $st => $label) {
            $tabs[$st] = ['label' => $label, 'count' => (int) ($counts[$st] ?? 0),
                'href' => route('supplies-bu.permintaan.index', array_merge(request()->except(['status', 'page']), ['status' => $st]))];
        }
    @endphp
    <x-tab-status :tabs="$tabs" :active="$status" />

    <div id="filterSection" class="bg-white border rounded-xl p-3 sm:p-4 {{ request()->hasAny(['search', 'dari', 'sampai']) ? '' : 'hidden' }}">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <input type="hidden" name="status" value="{{ $status }}">
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Cari Barang</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama / kode barang" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" placeholder="" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" placeholder="" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="lg:col-span-3 flex flex-col sm:flex-row gap-2 justify-end">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Terapkan</button>
                <a href="{{ route('supplies-bu.permintaan.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white border rounded-xl overflow-x-auto shadow-sm">
        <table data-server class="w-full text-sm min-w-[640px]">
            <thead class="bg-gray-50 text-gray-600 text-xs sm:text-sm">
                <tr>
                    @foreach(['nomor' => 'No.', 'tanggal' => 'Tanggal', 'barang' => 'Barang', 'jumlah' => 'Jumlah'] as $k => $judul)
                        <th data-sort="{{ $k }}" class="px-2 sm:px-4 py-3 text-left">{{ $judul }}</th>
                    @endforeach
                    <th class="px-2 sm:px-4 py-3 text-left">Status</th>
                    <th class="px-2 sm:px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($permintaan as $item)
                <tr class="hover:bg-gray-50">
                    <td class="px-2 sm:px-4 py-3 font-mono text-xs sm:text-sm whitespace-nowrap">{{ $item->no_tampil }}</td>
                    <td class="px-2 sm:px-4 py-3 text-xs sm:text-sm whitespace-nowrap">{{ $item->created_at->format('d M Y H:i') }}</td>
                    <td class="px-2 sm:px-4 py-3 font-medium text-xs sm:text-sm">{{ $item->barang->nama_barang ?? '-' }}</td>
                    <td class="px-2 sm:px-4 py-3 text-xs sm:text-sm whitespace-nowrap">{{ (float) $item->jumlah }} {{ $item->barang->satuan ?? '' }}</td>
                    <td class="px-2 sm:px-4 py-3">@include('supplies-bu._status')</td>
                    <td class="px-2 sm:px-4 py-3 whitespace-nowrap">
                        <button type="button" @click="detail = {{ Js::from($item->ringkas()) }}"
                                class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</button>
                        @if($item->status === 'pending_l1')
                        <form method="POST" action="{{ route('supplies-bu.permintaan.batalkan', $item->id) }}" class="inline" onsubmit="return confirm('Batalkan permintaan {{ $item->no_tampil }}?')">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold ml-3 bg-white border border-red-300 text-red-600 hover:bg-red-50">Batalkan</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="py-10 text-center text-gray-500 text-sm">Tidak ada permintaan di status ini</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($permintaan->hasPages())<div class="mt-4 px-2 sm:px-0">{{ $permintaan->links() }}</div>@endif

    @unless($halangan)
        @include('supplies-bu.permintaan._form')
    @endunless
    @include('supplies-bu._detail')
</div>

<script>
function requestForm(list) {
    return {
        barangList: list,
        max: 5,
        items: [{ id_barang: '', jumlah: 1, keterangan: '' }],
        picking: 0,            // kartu yang sedang memilih barang
        search: '',
        reasons: ['Stok habis', 'Rusak / perlu ganti', 'Kebutuhan baru'],
        get hasilCari() {
            const t = this.search.trim().toLowerCase();
            const rows = t === '' ? this.barangList
                : this.barangList.filter(b => b.nama.toLowerCase().includes(t) || String(b.kode || '').toLowerCase().includes(t));
            return rows.slice(0, 50);
        },
        get siap() {
            return this.items.length > 0 && this.items.every(it =>
                it.id_barang && parseFloat(it.jumlah) > 0 && parseFloat(it.jumlah) <= (this.barang(it.id_barang)?.stok ?? 0) && String(it.keterangan).trim() !== '');
        },
        barang(id) { return this.barangList.find(b => b.id == id) || null; },
        // placeholder bila barang belum punya foto: 2 huruf awal nama, warna tetap per barang
        inisial(b) {
            if (!b) return '';
            const kata = String(b.nama).trim().split(/\s+/);
            return ((kata[0] || '').charAt(0) + (kata[1] || '').charAt(0)).toUpperCase();
        },
        gayaInisial(b) {
            const h = b ? (Number(b.id) * 47) % 360 : 0;
            return `background:hsl(${h} 70% 92%);color:hsl(${h} 45% 32%)`;
        },
        dipakaiDiTempatLain(id, i) { return this.items.some((it, k) => k !== i && it.id_barang == id); },
        pilih(i, b) { this.items[i].id_barang = b.id; this.picking = null; this.search = ''; },
        tambah() {
            if (this.items.length >= this.max) return;
            this.items.push({ id_barang: '', jumlah: 1, keterangan: '' });
            this.picking = this.items.length - 1;
            this.search = '';
        },
        hapus(i) { this.items.splice(i, 1); this.picking = null; },
        ubahJumlah(i, d) {
            const v = (parseFloat(this.items[i].jumlah) || 0) + d;
            const maks = this.barang(this.items[i].id_barang)?.stok ?? v;
            this.items[i].jumlah = Math.min(maks, Math.max(1, Math.round(v * 100) / 100));
        }
    }
}
function permintaanModal() {
    return {
        createModalOpen: false,
        detail: null,
        submitting: false,
        submitToken: '',
        newToken() {
            return (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
                 : Date.now().toString(36) + Math.random().toString(36).slice(2);
        },
        init() {
            this.submitToken = this.newToken();
            // tombol "Back" browser (bfcache) tidak boleh meninggalkan form dalam keadaan terkunci
            window.addEventListener('pageshow', () => { this.submitting = false; this.submitToken = this.newToken(); });
        },
        openCreateModal() { this.submitting = false; this.createModalOpen = true; }
    }
}
</script>
@push('scripts')
<script>
document.getElementById('toggleFilterBtn')?.addEventListener('click', () => document.getElementById('filterSection').classList.toggle('hidden'));
</script>
@endpush
@endsection
