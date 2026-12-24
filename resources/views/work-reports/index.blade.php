@extends('layouts.app_work_sidebar')

@section('title', 'Laporan Pekerjaan')
@section('breadcrumb', 'Laporan Bulanan')

@section('content')
<div class="container mx-auto">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-3">
        <h1 class="text-xl font-bold text-gray-800">Laporan Pekerjaan</h1>
        <div class="flex flex-wrap gap-2">
            @if(auth()->user()->isWorkAdmin())
            <a href="{{ route('work-reports.categories.index') }}" class="inline-flex items-center h-9 px-3 rounded-lg border border-slate-200 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                <i class="fas fa-tags mr-2 text-slate-400"></i> Kelola Kategori
            </a>
            @endif
            <a href="{{ route('work-reports.create') }}" class="inline-flex items-center h-9 px-3 rounded-lg bg-blue-600 text-sm font-medium text-white hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i> Tambah Laporan
            </a>
        </div>
    </div>

    <!-- Filter Tahun, Bulan, Kategori & Lokasi -->
    @php
        [$tahunDipilih, $bulanDipilih] = explode('-', \Carbon\Carbon::parse($month)->format('Y-m'));
        $field = 'w-full h-9 rounded-lg border border-slate-200 bg-white px-2.5 text-sm text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
        $label = 'block mb-1 text-xs font-medium text-slate-500';
    @endphp
    <div class="bg-white border soft-border rounded-xl soft-shadow p-3 mb-4">
        <form id="filterForm" method="GET" action="{{ route('work-reports.index') }}" class="grid grid-cols-2 md:grid-cols-4 lg:flex lg:items-end gap-2">
            {{-- Controller & export tetap menerima month=YYYY-MM --}}
            <input type="hidden" name="month" id="filterMonth" value="{{ $month }}">

            <div class="lg:w-24">
                <label for="filterTahun" class="{{ $label }}">Tahun</label>
                <select id="filterTahun" class="{{ $field }}">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ (int) $tahunDipilih === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:w-36">
                <label for="filterBulan" class="{{ $label }}">Bulan</label>
                <select id="filterBulan" class="{{ $field }}">
                    @for($m = 1; $m <= 12; $m++)
                        @php $mm = sprintf('%02d', $m); @endphp
                        <option value="{{ $mm }}" {{ $bulanDipilih === $mm ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(2000, $m, 1)->isoFormat('MMMM') }}
                        </option>
                    @endfor
                </select>
            </div>

            <div class="col-span-2 md:col-span-1 lg:w-52">
                <label for="filterKategori" class="{{ $label }}">Kategori</label>
                <select id="filterKategori" name="category_id" class="{{ $field }}">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-span-2 md:col-span-1 lg:flex-1">
                <label for="filterLokasi" class="{{ $label }}">Lokasi</label>
                <input id="filterLokasi" type="text" name="location" value="{{ $location ?? '' }}" class="{{ $field }}" placeholder="Cari lokasi...">
            </div>

            <div class="col-span-2 md:col-span-4 flex gap-2">
                <button type="submit" class="flex-1 lg:flex-none inline-flex items-center justify-center font-medium transition px-4 py-2 rounded-lg text-sm bg-blue-600 hover:bg-blue-700 text-white">
                    <i class="fas fa-search mr-2"></i> Tampilkan
                </button>
                <a href="{{ route('work-reports.export', request()->query()) }}" class="flex-1 lg:flex-none inline-flex items-center justify-center h-9 px-4 rounded-lg border border-green-200 bg-green-50 text-sm font-medium text-green-700 hover:bg-green-100 transition whitespace-nowrap">
                    <i class="fas fa-file-excel mr-2"></i> Export Excel
                </a>
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-2 mt-2 pt-2 border-t soft-border-top text-xs text-slate-500">
            <span>Menampilkan <strong class="text-slate-800">{{ $reports->count() }}</strong> laporan</span>
            @if($categoryId || $location)
                <a href="{{ route('work-reports.index', ['month' => $month]) }}" class="text-blue-600 hover:underline">Reset filter</a>
            @endif
        </div>
    </div>

    @if($reports->count())
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($reports as $report)
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <!-- Foto Before & After -->
                <div class="grid grid-cols-2 gap-2 p-3 bg-gray-50">
                    @if($report->photo_before)
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Progres</p>
                            <img src="{{ route('private.storage', $report->photo_before) }}" 
                                 class="w-full h-32 object-cover rounded cursor-pointer report-image" 
                                 alt="Foto Progres">
                        </div>
                    @else
                        <div class="bg-gray-100 h-32 flex items-center justify-center text-gray-400 rounded">
                            <p class="text-xs">Tidak ada foto</p>
                        </div>
                    @endif
                    @if($report->photo_after)
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Selesai</p>
                            <img src="{{ route('private.storage', $report->photo_after) }}" 
                                 class="w-full h-32 object-cover rounded cursor-pointer report-image" 
                                 alt="Foto Selesai">
                        </div>
                    @else
                        <div class="bg-gray-100 h-32 flex items-center justify-center text-gray-400 rounded">
                            <p class="text-xs">Tidak ada foto</p>
                        </div>
                    @endif
                </div>

                <div class="p-4">
                    <div class="flex justify-between items-start mb-2">
                        <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">
                            {{ $report->category->name }}
                        </span>
                        @if($report->canBeModifiedBy(auth()->user()))
                            <div class="dropdown relative" x-data="{ open: false }">
                                <button @click="open = !open" class="text-gray-500 hover:text-gray-700">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-32 bg-white rounded-md shadow-lg z-10">
                                    <a href="{{ route('work-reports.edit', $report) }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Edit</a>
                                    <form method="POST" action="{{ route('work-reports.destroy', $report) }}" onsubmit="return confirm('Hapus laporan ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="mt-3 space-y-1 text-sm">
                        <p><i class="fas fa-layer-group w-5"></i> <strong>Lantai:</strong> {{ $report->floor }}</p>
                        <p><i class="fas fa-map-marker-alt w-5"></i> <strong>Lokasi:</strong> {{ $report->location }}</p>
                        @if($report->tiket)
                            <p><i class="fas fa-ticket-alt w-5"></i> <strong>Tiket:</strong> {{ $report->tiket->nomor_tiket }}</p>
                        @endif
                        <p><i class="fas fa-clock w-5"></i> <strong>Waktu:</strong> {{ $report->time_label }}</p>
                        <p class="mt-2 pt-2 border-t"><i class="fas fa-tasks w-5"></i> <strong>Keterangan:</strong> {{ $report->description }}</p>
                    </div>
                    <div class="mt-4 text-xs text-gray-400">
                        Dibuat oleh: {{ $report->creator->name }}<br>
                        {{ $report->created_at->diffForHumans() }}
                        @if(!$report->isEditable())
                            <span class="text-red-500 ml-2">(tidak dapat diedit)</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @else
    <div class="bg-white rounded-lg p-8 text-center text-gray-500 shadow">
        <i class="fas fa-folder-open text-4xl mb-2"></i>
        <p>Tidak ada laporan untuk periode ini.</p>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<!-- Modal untuk popup gambar besar -->
<div id="imageModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black bg-opacity-75 transition-opacity" style="display: none;">
    <div class="relative max-w-5xl max-h-screen p-4">
        <button id="closeModalBtn" class="absolute top-2 right-2 text-white text-3xl font-bold hover:text-gray-300">&times;</button>
        <img id="modalImage" class="max-w-full max-h-screen object-contain" alt="Gambar besar">
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gabungkan Tahun + Bulan menjadi month=YYYY-MM sebelum filter dikirim
    document.getElementById('filterForm').addEventListener('submit', () => {
        document.getElementById('filterMonth').value =
            document.getElementById('filterTahun').value + '-' + document.getElementById('filterBulan').value;
    });

    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const closeBtn = document.getElementById('closeModalBtn');

    // Fungsi buka modal
    function openModal(imgSrc) {
        modalImg.src = imgSrc;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    // Fungsi tutup modal
    function closeModal() {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        modalImg.src = '';
    }

    // Pasang event listener ke semua gambar dengan class report-image
    const reportImages = document.querySelectorAll('.report-image');
    reportImages.forEach(img => {
        img.addEventListener('click', (e) => {
            e.stopPropagation();
            openModal(img.src);
        });
    });

    // Tutup modal saat klik tombol close
    closeBtn.addEventListener('click', closeModal);

    // Tutup modal saat klik backdrop
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Tutup modal dengan tombol Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.style.display === 'flex') {
            closeModal();
        }
    });
});
</script>
@endpush