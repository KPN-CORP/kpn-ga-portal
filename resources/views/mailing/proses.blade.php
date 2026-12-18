{{-- [file name]: proses.blade.php --}}
@extends('layouts.app-mailing-sidebar')
@section('title', 'Proses Mailing Room')

@section('content')
@php
    // Filter dianggap aktif hanya jika nilainya terisi (bukan sekadar ada di URL)
    $activeCount = collect(['start_date', 'end_date', 'search', 'lantai'])->filter(fn ($k) => request()->filled($k))->count();
    $hasFilter   = collect(['start_date', 'end_date', 'lantai'])->contains(fn ($k) => request()->filled($k));
@endphp
<div class="space-y-4">
    {{-- HEADER --}}
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-lg md:text-2xl font-bold text-gray-900">Proses Mailing Room</h1>
            <p class="text-xs md:text-sm text-gray-600">Tracking: Mailing Room → Lantai 47 → Selesai</p>
            
            {{-- TAMPILKAN INFO AKSES --}}
            @if(isset($canViewAll))
                @if($canViewAll)
                    <div class="mt-1">
                        <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-md">
                            <i class="fas fa-user-shield mr-1"></i> Admin: Dapat melihat semua mailing
                        </span>
                    </div>
                @else
                    <div class="mt-1">
                        <span class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs rounded-md">
                            <i class="fas fa-user mr-1"></i> User: Hanya melihat mailing ditujukan kepada Anda
                        </span>
                        @if($pelangganId)
                            <span class="ml-2 text-xs text-gray-500">(ID Pelanggan: {{ $pelangganId }})</span>
                        @endif
                    </div>
                @endif
            @endif
        </div>
        <div class="flex gap-2">
            <a href="{{ route('mailing.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                + Input Mailing Room
            </a>
        </div>
    </div>

    @include('mailing.partials.flash')

    {{-- ================= CARI, SCAN, FILTER ================= --}}
    <form method="GET" action="{{ route('mailing.proses') }}" class="bg-white border rounded-xl p-4 space-y-3">
        @if(request()->filled('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <div class="flex flex-wrap gap-2">
            <input id="f_search" type="search" name="search" value="{{ request('search') }}" autocomplete="off"
                   aria-label="Cari dokumen" placeholder="Cari resi, nama, pengirim, ekspedisi..."
                   class="w-full sm:w-auto sm:flex-1 min-w-0 border rounded-lg px-3 py-3 text-sm">
            <button type="submit" class="flex-1 sm:flex-none px-4 py-3 rounded-lg text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700">
                <i class="fas fa-search mr-1"></i> Cari
            </button>
            <button type="button" id="scanBtn" class="flex-1 sm:flex-none px-4 py-3 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700">
                <i class="fas fa-barcode mr-1"></i> Scan
            </button>
            <button id="toggleFilterBtn" type="button" aria-label="Filter"
                    aria-controls="filterSection" aria-expanded="{{ $hasFilter ? 'true' : 'false' }}"
                    class="px-4 py-3 rounded-lg text-sm font-semibold border transition
                           {{ $hasFilter ? 'bg-blue-100 border-blue-300 text-blue-700' : 'bg-gray-100 hover:bg-gray-200 border-transparent' }}">
                <i class="fas fa-sliders-h"></i>
                <i id="filterChevron" class="fas fa-chevron-down text-xs transition-transform {{ $hasFilter ? 'rotate-180' : '' }}"></i>
            </button>
        </div>
        <p class="text-xs text-gray-500">
            Menampilkan
            @if($mulai->equalTo($akhir)) {{ $mulai->isToday() ? 'hari ini' : $mulai->format('d M Y') }}.
            @else {{ $mulai->format('d M Y') }} s/d {{ $akhir->format('d M Y') }}. @endif
            Pencarian otomatis mencakup {{ $hariCari }} hari terakhir.
        </p>

        <div id="filterSection" class="{{ $hasFilter ? '' : 'hidden' }} pt-3 border-t space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="f_start_date" class="block text-xs font-medium text-gray-700 mb-1">Tanggal mulai (opsional)</label>
                    <input id="f_start_date" type="date" name="start_date" value="{{ request('start_date') }}" class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="f_end_date" class="block text-xs font-medium text-gray-700 mb-1">Tanggal akhir (opsional)</label>
                    <input id="f_end_date" type="date" name="end_date" value="{{ request('end_date') }}" class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="f_lantai" class="block text-xs font-medium text-gray-700 mb-1">Lantai tujuan</label>
                    <select id="f_lantai" name="lantai" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <option value="">Semua lantai</option>
                        @foreach($daftarLantai as $lt)
                        <option value="{{ $lt }}" {{ (string) request('lantai') === (string) $lt ? 'selected' : '' }}>Lantai {{ $lt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                @foreach([0 => 'Hari ini', 7 => '7 hari', 14 => '14 hari'] as $hari => $label)
                <a href="{{ route('mailing.proses', array_merge(request()->except(['start_date', 'end_date', 'page']), ['start_date' => today()->subDays($hari)->format('Y-m-d'), 'end_date' => today()->format('Y-m-d')])) }}"
                   class="px-3 py-2 border rounded-full hover:bg-gray-50">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </form>

    @include('mailing.partials.filter-chips', [
        'route'   => 'mailing.proses',
        'filters' => ['start_date' => 'Mulai', 'end_date' => 'Akhir', 'lantai' => 'Lantai', 'search' => 'Cari'],
    ])

    {{-- ================= TAB STATUS ================= --}}
    @php
        $tabAktif = in_array(request('status'), ['Mailing Room', 'Lantai 47'], true) ? request('status') : '';
        $tabs = ['' => $jumlahStatus->sum(), 'Mailing Room' => $jumlahStatus['Mailing Room'] ?? 0, 'Lantai 47' => $jumlahStatus['Lantai 47'] ?? 0];
    @endphp
    <div class="flex gap-2 overflow-x-auto">
        @foreach($tabs as $st => $jml)
        <a href="{{ route('mailing.proses', array_filter(array_merge(request()->except(['status', 'page']), ['status' => $st]))) }}"
           @if($tabAktif === $st) aria-current="page" @endif
           class="shrink-0 px-4 py-2 rounded-lg text-sm font-semibold border {{ $tabAktif === $st ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
            {{ $st ?: 'Semua' }} ({{ $jml }})
        </a>
        @endforeach
    </div>

    {{-- Dicari, tetapi sudah diserahkan --}}
    @foreach($sudahSelesai as $m)
    <div class="p-3 bg-green-50 border border-green-200 rounded-xl text-sm text-green-900">
        <i class="fas fa-check-circle mr-1"></i>
        <span class="font-semibold break-all">{{ $m->mailing_resi }}</span> untuk {{ $m->mailing_penerima }}:
        sudah diserahkan ke <span class="font-semibold">{{ $m->mailing_penerima_distribusi ?: '-' }}</span>,
        {{ $m->mailing_tanggal_selesai?->format('d M Y, H:i') }}
    </div>
    @endforeach

    {{-- Hasil scan yang tidak ada di daftar halaman ini --}}
    <div id="hasilScan" class="hidden space-y-2">
        <p class="text-sm font-semibold text-gray-700">Hasil scan</p>
        <div id="hasilScanList" class="space-y-2"></div>
    </div>

    {{-- MAILING LIST --}}
    <div class="space-y-3">
        @foreach($mailings as $m)
        <div data-mailing-id="{{ $m->id_mailing }}" 
             data-status="{{ $m->mailing_status }}"
             data-resi="{{ $m->mailing_resi }}"
             class="bg-white rounded-xl border border-gray-200 p-4 relative group mailing-item cursor-pointer hover:border-blue-300 transition-colors">
            
            <div class="absolute left-4 top-4">
                <input type="checkbox" value="{{ $m->id_mailing }}" data-status="{{ $m->mailing_status }}"
                       aria-label="Pilih {{ $m->mailing_resi }}"
                       class="mailing-checkbox h-5 w-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
            </div>

            <div class="pl-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <i class="fas fa-box text-blue-500"></i>
                            <h3 class="font-bold text-gray-900 break-all">{{ $m->mailing_resi }}</h3>
                            @if($m->mailing_expedisi)
                            <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs rounded">
                                {{ $m->mailing_expedisi }}
                            </span>
                            @endif
                            @if($m->mailing_lantai)
                            <span class="px-2 py-0.5 bg-blue-50 text-blue-700 text-xs rounded font-medium">
                                Lantai {{ $m->mailing_lantai }}
                            </span>
                            @endif
                        </div>
                        <div class="text-sm text-gray-600 mb-1">
                            {{ $m->mailing_pengirim }} → 
                            <span class="font-medium">{{ $m->mailing_penerima }}</span>
                        </div>
                        
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                            <div>
                                <i class="fas fa-calendar mr-1"></i>
                                {{ $m->mailing_tanggal_input->format('d M Y, H:i') }}
                            </div>
                            @if($m->mailing_tanggal_ob47)
                            <div>
                                <i class="fas fa-arrow-right text-indigo-500 mr-1"></i>
                                Lantai 47: {{ $m->mailing_tanggal_ob47->format('d M Y, H:i') }}
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @php
                            $umur = (int) $m->mailing_tanggal_input->copy()->startOfDay()->diffInDays(today());
                            $statusColors = [
                                'Mailing Room' => 'bg-blue-100 text-blue-700 border-blue-200',
                                'Lantai 47' => 'bg-indigo-100 text-indigo-700 border-indigo-200',
                                'Selesai' => 'bg-green-100 text-green-700 border-green-200'
                            ];
                            $colorClass = $statusColors[$m->mailing_status] ?? 'bg-gray-100 text-gray-700 border-gray-300';
                        @endphp
                        @if($umur > 1)
                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $umur > 3 ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-800' }}">
                            {{ $umur }} hari
                        </span>
                        @endif
                        <span class="px-3 py-1 rounded-full text-xs font-semibold border {{ $colorClass }}">
                            {{ $m->mailing_status }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        @endforeach

        @if($mailings->count() == 0)
        <div class="text-center py-10 border-2 border-dashed border-gray-300 rounded-xl">
            <i class="fas fa-inbox text-4xl text-gray-400 mb-3"></i>
            <p class="font-semibold text-gray-600">Tidak ada data mailing</p>
            <p class="text-sm text-gray-500 mt-1">
                @if(request()->filled('search'))
                Tidak ditemukan pada {{ $mulai->format('d M Y') }} s/d {{ $akhir->format('d M Y') }}. Untuk dokumen lebih lama, isi tanggal di Filter.
                @elseif($activeCount > 0)
                Coba ubah filter
                @else
                Semua mailing sudah diproses
                @endif
            </p>
        </div>
        @endif
    </div>

    {{-- PAGINATION --}}
    @if($mailings->hasPages())
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-sm text-gray-600">
                Menampilkan {{ $mailings->firstItem() }} - {{ $mailings->lastItem() }} dari {{ $mailings->total() }} data
            </div>
            <div>
                {{ $mailings->links() }}
            </div>
        </div>
    </div>
    @endif

    {{-- TOMBOL AKSI: menempel di bawah layar selama ada dokumen terpilih --}}
    <div id="bulkActions" class="hidden sticky bottom-3 z-30 bg-white border border-gray-300 rounded-xl p-3 shadow-lg space-y-2">
        <div class="flex items-center justify-between gap-2">
            <p class="text-sm font-semibold text-gray-900"><span id="selectedCount">0</span> dipilih</p>
            <div class="flex gap-2">
                <button type="button" id="selectAllBtn" class="px-3 py-2 text-blue-700 text-sm font-medium hover:bg-blue-50 rounded-lg">Pilih semua</button>
                <button type="button" id="deselectAllBtn" class="px-3 py-2 text-gray-700 text-sm font-medium hover:bg-gray-100 rounded-lg">Batalkan</button>
            </div>
        </div>
        <div id="campuranInfo" class="hidden text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">
            <p class="mb-2">Status dokumen terpilih berbeda. Proses satu status dulu:</p>
            <div class="flex flex-wrap gap-2">
                <button type="button" data-hanya="Mailing Room" class="px-3 py-2 bg-white border border-amber-300 rounded-lg font-medium"></button>
                <button type="button" data-hanya="Lantai 47" class="px-3 py-2 bg-white border border-amber-300 rounded-lg font-medium"></button>
            </div>
        </div>
        <button type="button" id="bulkMoveBtn" class="hidden w-full px-4 py-3 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700">
            <i class="fas fa-arrow-right mr-2"></i>Pindahkan ke Lantai 47
        </button>
        <button type="button" id="bulkCompleteBtn" class="hidden w-full px-4 py-3 bg-green-600 text-white rounded-lg text-sm font-semibold hover:bg-green-700">
            <i class="fas fa-check-circle mr-2"></i>Selesaikan Distribusi
        </button>
    </div>
</div>

{{-- [file name]: proses.blade.php - Bagian modal bulk complete --}}
<div id="bulkCompleteModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md max-h-[95vh] overflow-y-auto">
        <div class="p-6">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-lg"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Selesaikan Distribusi</h3>
                    <p class="text-sm text-gray-600" id="completeCountText">0 item terpilih</p>
                </div>
            </div>
            
            {{-- FORM DENGAN SISTEM YANG BENAR --}}
            <form id="bulkCompleteForm" method="POST" action="{{ route('mailing.bulk-selesai') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                
                {{-- Hidden inputs untuk mailing_ids --}}
                <div id="hiddenMailingIdsContainer"></div>

                <p id="tujuanInfo" class="hidden p-3 bg-gray-50 border rounded-lg text-sm text-gray-700"></p>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user-check text-gray-500 mr-2"></i>
                        Diterima oleh
                        <span class="text-red-500">*</span>
                    </label>
                    
                    <div class="space-y-3">
                        {{-- SARAN: nama terdaftar & yang biasa mengambil. Tidak pernah terisi otomatis. --}}
                        <div id="saranPenerima" class="hidden flex-wrap gap-2"></div>

                        {{-- SEARCH INPUT --}}
                        <div class="relative">
                            <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden">
                                <i class="fas fa-search text-gray-400 ml-3"></i>
                                <input type="text" 
                                       id="penerimaSearch" 
                                       placeholder="Ketik nama penerima..."
                                       class="flex-1 min-w-0 px-3 py-2 text-sm outline-none">
                                <button type="button" 
                                        id="toggleManualBtn"
                                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-sm font-medium border-l">
                                    Manual
                                </button>
                            </div>
                            
                            {{-- SEARCH RESULTS --}}
                            <div id="penerimaResults" class="hidden absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                                <div class="p-2 border-b bg-gray-50">
                                    <p class="text-xs text-gray-600">Klik untuk memilih penerima</p>
                                </div>
                                <div id="penerimaList" class="max-h-48 overflow-y-auto">
                                    {{-- Results akan dimuat via JavaScript --}}
                                </div>
                            </div>
                        </div>
                        
                        {{-- MANUAL INPUT (HIDDEN DEFAULT) --}}
                        <div id="manualInputContainer" class="hidden">
                            <input type="text" 
                                   id="manualPenerima" 
                                   placeholder="Masukkan nama penerima manual..."
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <p class="text-xs text-gray-500 mt-1">
                                Nama manual tidak terhubung ke akun, jadi arsipnya tidak terlihat oleh penerima.
                            </p>
                            <div id="manualMirip" class="hidden flex-wrap gap-2 mt-2"></div>
                        </div>
                        
                        {{-- HIDDEN INPUTS UNTUK FORM SUBMIT --}}
                        <input type="hidden" id="selectedPenerimaId" name="penerima_id" value="">
                        <input type="hidden" id="selectedPenerimaNama" name="mailing_penerima_distribusi" value="">
                        
                        {{-- SELECTED DISPLAY --}}
                        <div id="selectedPenerimaDisplay" class="hidden p-3 bg-green-50 border border-green-200 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs text-green-600 font-medium">Penerima terpilih:</p>
                                    <p class="text-sm font-semibold text-gray-800" id="displayPenerimaNama"></p>
                                    <p class="text-xs text-gray-500" id="displayPenerimaSource"></p>
                                </div>
                                <button type="button" 
                                        onclick="clearPenerima()" 
                                        class="text-red-500 hover:text-red-700">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-camera text-gray-500 mr-2"></i>
                        Foto Bukti Distribusi
                        <span class="text-red-500">*</span>
                    </label>
                    
                    {{-- PILIHAN KAMERA --}}
                    <div class="space-y-3">
                        {{-- Input file hidden --}}
                        <input type="file" 
                               name="mailing_foto" 
                               accept="image/*" 
                               id="mailingFotoInput"
                               required 
                               class="hidden">
                        
                        {{-- Tombol pilihan --}}
                        <div class="grid grid-cols-2 gap-3">
                            {{-- KAMERA HP --}}
                            <button type="button" 
                                    onclick="openCameraPhone()"
                                    class="flex flex-col items-center justify-center p-4 bg-blue-50 border-2 border-blue-200 rounded-xl hover:bg-blue-100 transition-colors">
                                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center mb-2">
                                    <i class="fas fa-camera text-blue-600 text-lg"></i>
                                </div>
                                <span class="font-semibold text-blue-700 text-sm">Kamera HP</span>
                            </button>
                            
                            {{-- GALERI --}}
                            <button type="button" 
                                    onclick="openGallery()"
                                    class="flex flex-col items-center justify-center p-4 bg-purple-50 border-2 border-purple-200 rounded-xl hover:bg-purple-100 transition-colors">
                                <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center mb-2">
                                    <i class="fas fa-images text-purple-600 text-lg"></i>
                                </div>
                                <span class="font-semibold text-purple-700 text-sm">Galeri</span>
                            </button>
                        </div>
                        
                        {{-- FOTO PREVIEW --}}
                        <div id="fotoPreview" class="hidden">
                            <div class="border-2 border-green-200 rounded-xl p-4 bg-green-50">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-check-circle text-green-500"></i>
                                        <p class="text-sm font-semibold text-green-800">Foto siap diupload</p>
                                    </div>
                                    <button type="button" 
                                            onclick="removeFoto()" 
                                            class="text-red-500 hover:text-red-700">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                
                                <div class="flex items-center gap-3">
                                    <div class="w-16 h-16 bg-white rounded-lg overflow-hidden border border-green-200">
                                        <img id="fotoPreviewImage" 
                                             src="" 
                                             alt="Preview" 
                                             class="w-full h-full object-cover">
                                    </div>
                                    
                                    <div class="flex-1">
                                        <p id="fotoFileName" class="text-sm font-medium text-gray-900 truncate"></p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span id="fotoFileSize" class="text-xs text-gray-500"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex gap-3 pt-6">
                    <button type="button" id="cancelBulkComplete" class="flex-1 px-4 py-3 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" id="submitBulkComplete" class="flex-1 px-4 py-3 bg-green-600 text-white rounded-lg text-sm font-medium hover:bg-green-700">
                        Simpan Distribusi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- BULK MOVE MODAL - SUPER SIMPLE --}}
<div id="bulkMoveModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl w-full max-w-md">
        <div class="p-6">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center">
                    <i class="fas fa-arrow-right text-indigo-600 text-lg"></i>
                </div>
                <div>
                    <h3 class="text-xl font-bold text-gray-900">Pindahkan ke Lantai 47</h3>
                    <p class="text-sm text-gray-600" id="moveCountText">0 item terpilih</p>
                </div>
            </div>
            <div class="space-y-4">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <p class="text-sm text-blue-800">Anda akan memindahkan <span id="moveCount">0</span> mailing ke status "Lantai 47"</p>
                </div>
                
                {{-- SIMPLE FORM - NO AJAX --}}
                <form id="bulkMoveForm" method="POST" action="{{ route('mailing.bulk-lantai47') }}">
                    @csrf
                    
                    {{-- Hidden inputs untuk mailing_ids --}}
                    <div id="hiddenMoveIdsContainer"></div>
                    
                    <div class="flex gap-3">
                        <button type="button" id="cancelBulkMove" class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" id="confirmBulkMove" class="flex-1 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700">
                            Ya, Pindahkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ================= FILTER TOGGLE =================
    // Status buka/tutup awal sudah ditentukan server (terbuka jika ada filter aktif)
    const toggleFilterBtn = document.getElementById('toggleFilterBtn');
    const filterSection   = document.getElementById('filterSection');
    const filterChevron   = document.getElementById('filterChevron');

    if (toggleFilterBtn && filterSection) {
        toggleFilterBtn.addEventListener('click', function() {
            const isHidden = filterSection.classList.toggle('hidden');
            toggleFilterBtn.setAttribute('aria-expanded', String(!isHidden));
            if (filterChevron) filterChevron.classList.toggle('rotate-180', !isHidden);
        });
    }

    // ================= DATE VALIDATION =================
    document.querySelectorAll('input[type="date"]').forEach(input => {
        input.addEventListener('change', function() {
            const startDate = document.querySelector('input[name="start_date"]');
            const endDate = document.querySelector('input[name="end_date"]');
            
            if (startDate.value && endDate.value && startDate.value > endDate.value) {
                alert('Tanggal mulai tidak boleh lebih besar dari tanggal akhir');
                this.value = '';
            }
        });
    });
    
    // ================= BULK SELECTION LOGIC =================
    // id -> { status, resi }. Bisa berisi hasil scan yang tidak ada di halaman ini.
    const selectedMailings = new Map();
    const urlCariResi = @json(route('mailing.cari-resi'));
    const urlSaran    = @json(route('mailing.saran-penerima'));
    let isManualMode = false;
    let currentSelectedPenerima = {
        id: '',
        nama: '',
        source: '' // 'search' atau 'manual'
    };
    
    // Data pelanggan dari PHP (simpan sebagai array)
    const pelanggans = @json($pelanggans->map(function($p) {
        return ['id' => $p->id_pelanggan, 'nama' => $p->nama_pelanggan];
    }));
    
    function buat(tag, kelas, teks) {
        const el = document.createElement(tag);
        if (kelas) el.className = kelas;
        if (teks !== undefined) el.textContent = teks;
        return el;
    }

    async function ambilJson(url, params) {
        const r = await fetch(url + '?' + new URLSearchParams(params), { headers: { Accept: 'application/json' } });
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    }

    function updateUI() {
        const count = selectedMailings.size;
        document.getElementById('selectedCount').textContent = count;
        document.getElementById('bulkActions').classList.toggle('hidden', count === 0);

        document.querySelectorAll('.mailing-checkbox').forEach(cb => {
            cb.checked = selectedMailings.has(cb.value);
            const kartu = cb.closest('.mailing-item');
            kartu.classList.toggle('border-blue-500', cb.checked);
            kartu.classList.toggle('bg-blue-50', cb.checked);
        });

        const jumlah = { 'Mailing Room': 0, 'Lantai 47': 0 };
        selectedMailings.forEach(m => { jumlah[m.status]++; });
        const campuran = jumlah['Mailing Room'] > 0 && jumlah['Lantai 47'] > 0;
        document.getElementById('campuranInfo').classList.toggle('hidden', !campuran);
        document.querySelectorAll('[data-hanya]').forEach(b => {
            b.textContent = `Hanya ${b.dataset.hanya} (${jumlah[b.dataset.hanya]})`;
        });
        document.getElementById('bulkMoveBtn').classList.toggle('hidden', campuran || !jumlah['Mailing Room']);
        document.getElementById('bulkCompleteBtn').classList.toggle('hidden', campuran || !jumlah['Lantai 47']);

        document.getElementById('completeCountText').textContent = count + ' item terpilih';
        document.getElementById('moveCountText').textContent = count + ' item terpilih';
        document.getElementById('moveCount').textContent = count;
    }

    function pilihKartu(kartu, pilih) {
        const id = kartu.dataset.mailingId;
        if (pilih) selectedMailings.set(id, { status: kartu.dataset.status, resi: kartu.dataset.resi });
        else selectedMailings.delete(id);
    }

    // ================= EVENT LISTENERS =================
    document.querySelectorAll('.mailing-item').forEach(pasangKartu);

    function pasangKartu(kartu) {
        kartu.addEventListener('click', function(e) {
            if (e.target.closest('.mailing-checkbox')) return;
            pilihKartu(kartu, !selectedMailings.has(kartu.dataset.mailingId));
            updateUI();
        });
        kartu.querySelector('.mailing-checkbox').addEventListener('change', function() {
            pilihKartu(kartu, this.checked);
            updateUI();
        });
    }

    document.getElementById('selectAllBtn').addEventListener('click', function() {
        document.querySelectorAll('.mailing-item').forEach(k => pilihKartu(k, true));
        updateUI();
    });

    document.getElementById('deselectAllBtn').addEventListener('click', function() {
        selectedMailings.clear();
        updateUI();
    });

    document.querySelectorAll('[data-hanya]').forEach(b => b.addEventListener('click', () => {
        [...selectedMailings].forEach(([id, m]) => { if (m.status !== b.dataset.hanya) selectedMailings.delete(id); });
        updateUI();
    }));

    // ================= SCAN BARCODE =================
    function tambahHasilScan(m) {
        let kartu = document.querySelector(`.mailing-item[data-mailing-id="${CSS.escape(m.id)}"]`);
        if (!kartu) {
            kartu = buat('div', 'mailing-item flex items-start gap-3 bg-white rounded-xl border border-gray-200 p-4 cursor-pointer');
            Object.assign(kartu.dataset, { mailingId: m.id, status: m.status, resi: m.resi });
            const cb = buat('input', 'mailing-checkbox h-5 w-5 mt-0.5 rounded border-gray-300 text-blue-600');
            cb.type = 'checkbox';
            cb.value = m.id;
            cb.setAttribute('aria-label', 'Pilih ' + m.resi);
            const isi = buat('div', 'min-w-0');
            isi.append(
                buat('p', 'font-bold text-gray-900 break-all', m.resi),
                buat('p', 'text-sm text-gray-600', `${m.pengirim} → ${m.penerima}`),
                buat('p', 'text-xs text-gray-500', `${m.ekspedisi} · Tujuan lantai ${m.lantai ?? '-'} · Status: ${m.status} · ${m.tanggal_input ?? ''}`)
            );
            kartu.append(cb, isi);
            document.getElementById('hasilScanList').prepend(kartu);
            document.getElementById('hasilScan').classList.remove('hidden');
            pasangKartu(kartu);
        }
        pilihKartu(kartu, true);
        updateUI();
    }

    function kotakScan(m, aksi) {
        const selesai = m.status === 'Selesai';
        const kotak = buat('div', 'p-3 rounded-lg border text-sm ' + (aksi ? 'bg-blue-50 border-blue-200' : 'bg-green-50 border-green-200'));
        kotak.append(
            buat('p', 'font-semibold text-gray-900 break-all', m.resi),
            buat('p', 'text-gray-700', `Untuk ${m.penerima} · Tujuan lantai ${m.lantai ?? '-'}`),
            buat('p', 'font-medium ' + (aksi ? 'text-blue-700' : 'text-green-700'), selesai
                ? `Sudah diserahkan ke ${m.diterima_oleh || '-'}, ${m.tanggal_selesai ?? ''}`
                : (aksi ? `Status: ${m.status}` : `✓ Terpilih · Status: ${m.status}`))
        );
        if (aksi) {
            const b = buat('button', 'mt-2 px-3 py-2 bg-blue-600 text-white rounded-lg font-medium', 'Pilih ini');
            b.type = 'button';
            b.onclick = () => { aksi(); kotak.replaceWith(kotakScan(m)); };
            kotak.append(b);
        }
        return kotak;
    }

    document.getElementById('scanBtn').addEventListener('click', function() {
        if (!window.MailingScanner) { alert('Scanner belum siap. Tunggu sebentar atau muat ulang halaman.'); return; }
        window.MailingScanner.open({
            judul: 'Scan dokumen',
            petunjuk: 'Arahkan ke barcode resi. Bisa lanjut scan dokumen berikutnya tanpa menutup.',
            onCodes: async (codes, ui) => {
                const hasil = await Promise.all(codes.map(resi => ambilJson(urlCariResi, { resi })));
                const tampil = [];
                hasil.forEach(({ persis, data }) => {
                    const proses = data.filter(m => m.status !== 'Selesai');
                    // Otomatis dipilih hanya bila pasti: resi sama persis dan satu dokumen
                    if (persis && proses.length === 1) {
                        tambahHasilScan(proses[0]);
                        tampil.push(kotakScan(proses[0]));
                    } else if (proses.length) {
                        proses.forEach(m => tampil.push(kotakScan(m, () => {
                            tambahHasilScan(m);
                            ui.tombolSelesai(`Selesai (${selectedMailings.size})`);
                        })));
                    } else if (data.length) {
                        tampil.push(kotakScan(data[0]));
                    }
                });
                if (!tampil.length) {
                    tampil.push(buat('p', 'p-3 rounded-lg border border-red-200 bg-red-50 text-sm text-red-700 break-all',
                        `${codes.join(', ')} tidak ditemukan dalam {{ $hariCari }} hari terakhir.`));
                }
                ui.hasil(...tampil);
                ui.tombolSelesai(selectedMailings.size ? `Selesai (${selectedMailings.size})` : 'Selesai');
            },
        });
    });

    // ================= PENERIMA FUNCTIONS =================
    
    // Bulk Complete button click
    document.getElementById('bulkCompleteBtn')?.addEventListener('click', function() {
        if (selectedMailings.size === 0) return;
        
        // Clear previous hidden inputs
        const container = document.getElementById('hiddenMailingIdsContainer');
        container.innerHTML = '';
        
        // Add hidden inputs for each selected mailing
        [...selectedMailings.keys()].forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'mailing_ids[]';
            input.value = id;
            container.appendChild(input);
        });
        
        // Reset form state
        resetModal();
        
        // Show modal
        document.getElementById('bulkCompleteModal').classList.remove('hidden');
        muatSaran([...selectedMailings.keys()]);
    });

    // Tombol nama; nama terdaftar memakai ID supaya arsip terlihat di akun penerima
    function tombolNama(p, keterangan) {
        const b = buat('button', 'px-3 py-2 border rounded-lg text-sm font-medium text-left '
            + (p.id ? 'bg-blue-50 border-blue-200 text-blue-800' : 'bg-gray-50 border-gray-300 text-gray-700'), p.nama);
        b.type = 'button';
        if (keterangan) b.append(buat('span', 'block text-xs font-normal opacity-75', keterangan));
        b.onclick = () => {
            resetManualMode();
            document.getElementById('penerimaSearch').value = p.nama;
            currentSelectedPenerima = { id: p.id, nama: p.nama, source: p.id ? 'search' : 'manual' };
            updatePenerimaDisplay();
        };
        return b;
    }

    function isiTombol(wadah, tombol) {
        wadah.replaceChildren(...tombol);
        wadah.classList.toggle('hidden', !tombol.length);
        wadah.classList.toggle('flex', tombol.length > 0);
    }

    let nomorSaran = 0;
    async function muatSaran(ids) {
        const nomor = ++nomorSaran;
        const wadah = document.getElementById('saranPenerima');
        const info = document.getElementById('tujuanInfo');
        isiTombol(wadah, []);
        info.classList.add('hidden');
        try {
            const params = new URLSearchParams();
            ids.slice(0, 200).forEach(id => params.append('ids[]', id));
            const { tujuan, saran } = await ambilJson(urlSaran, params);
            if (nomor !== nomorSaran) return;
            if (tujuan.length) {
                info.textContent = 'Ditujukan kepada: ' + tujuan.join(', ');
                info.classList.remove('hidden');
            }
            isiTombol(wadah, saran.map(p => tombolNama(p,
                [p.kali ? `${p.kali}x menerima` : '', p.id ? '' : 'belum terdaftar'].filter(Boolean).join(' · '))));
        } catch (e) { /* saran saja; pencarian manual tetap bisa */ }
    }
    
    // Reset modal state
    function resetModal() {
        // Reset form inputs
        document.getElementById('bulkCompleteForm').reset();
        
        // Reset penerima
        clearPenerima();
        resetManualMode();
        
        // Reset foto
        removeFoto();
        
        // Reset state
        currentSelectedPenerima = { id: '', nama: '', source: '' };
    }
    
    // Search penerima
    document.getElementById('penerimaSearch')?.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        const resultsDiv = document.getElementById('penerimaList');
        const resultsContainer = document.getElementById('penerimaResults');
        
        if (searchTerm.length < 2) {
            resultsContainer.classList.add('hidden');
            return;
        }
        
        // Filter pelanggan
        const filtered = pelanggans.filter(pelanggan => 
            pelanggan.nama.toLowerCase().includes(searchTerm)
        );
        
        // Display results
        if (filtered.length > 0) {
            resultsDiv.replaceChildren(...filtered.slice(0, 50).map(pelanggan => {
                const opsi = buat('div', 'p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-100 penerima-option');
                opsi.dataset.id = pelanggan.id;
                opsi.dataset.nama = pelanggan.nama;
                opsi.append(buat('div', 'font-medium text-gray-800', pelanggan.nama), buat('div', 'text-xs text-gray-500', 'ID: ' + pelanggan.id));
                return opsi;
            }));
            
            resultsContainer.classList.remove('hidden');
            
            // Add click events
            document.querySelectorAll('.penerima-option').forEach(option => {
                option.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const nama = this.getAttribute('data-nama');
                    
                    selectPenerimaFromSearch(id, nama);
                });
            });
        } else {
            resultsDiv.innerHTML = `
                <div class="p-4 text-center text-gray-500">
                    <i class="fas fa-search text-gray-300 text-lg mb-2"></i>
                    <p class="text-sm">Tidak ditemukan</p>
                    <p class="text-xs">Klik "Manual" untuk input nama</p>
                </div>
            `;
            resultsContainer.classList.remove('hidden');
        }
    });
    
    // Select penerima from search
    function selectPenerimaFromSearch(id, nama) {
        currentSelectedPenerima = {
            id: id,
            nama: nama,
            source: 'search'
        };
        
        updatePenerimaDisplay();
        document.getElementById('penerimaResults').classList.add('hidden');
        document.getElementById('penerimaSearch').value = nama;
    }
    
    // Update penerima display
    function updatePenerimaDisplay() {
        const displayDiv = document.getElementById('selectedPenerimaDisplay');
        const displayNama = document.getElementById('displayPenerimaNama');
        const displaySource = document.getElementById('displayPenerimaSource');
        
        if (currentSelectedPenerima.nama) {
            displayNama.textContent = currentSelectedPenerima.nama;
            
            if (currentSelectedPenerima.source === 'search') {
                displaySource.textContent = 'Dipilih dari daftar';
            } else {
                displaySource.textContent = 'Input manual';
            }
            
            displayDiv.classList.remove('hidden');
            
            // Update hidden inputs for form submit
            document.getElementById('selectedPenerimaId').value = currentSelectedPenerima.id;
            document.getElementById('selectedPenerimaNama').value = currentSelectedPenerima.nama;
        } else {
            displayDiv.classList.add('hidden');
            document.getElementById('selectedPenerimaId').value = '';
            document.getElementById('selectedPenerimaNama').value = '';
        }
    }
    
    // Clear penerima
    window.clearPenerima = function() {
        currentSelectedPenerima = { id: '', nama: '', source: '' };
        document.getElementById('penerimaSearch').value = '';
        document.getElementById('manualPenerima').value = '';
        updatePenerimaDisplay();
        document.getElementById('penerimaResults').classList.add('hidden');
    };
    
    // Reset manual mode
    function resetManualMode() {
        isManualMode = false;
        document.getElementById('manualInputContainer').classList.add('hidden');
        isiTombol(document.getElementById('manualMirip'), []);
        const toggleBtn = document.getElementById('toggleManualBtn');
        if (toggleBtn) {
            toggleBtn.innerHTML = 'Manual';
            toggleBtn.classList.remove('bg-yellow-100', 'text-yellow-700');
        }
        document.getElementById('penerimaSearch').disabled = false;
        document.getElementById('penerimaSearch').placeholder = 'Ketik nama penerima...';
    }
    
    // Toggle manual input
    document.getElementById('toggleManualBtn')?.addEventListener('click', function() {
        isManualMode = !isManualMode;
        const manualContainer = document.getElementById('manualInputContainer');
        const searchInput = document.getElementById('penerimaSearch');
        
        if (isManualMode) {
            // Switch to manual mode
            manualContainer.classList.remove('hidden');
            this.innerHTML = '← Kembali';
            this.classList.add('bg-yellow-100', 'text-yellow-700');
            searchInput.placeholder = 'Input manual aktif';
            searchInput.disabled = true;
            searchInput.value = '';
            
            // Clear previous selection
            clearPenerima();
            
            // Focus on manual input
            setTimeout(() => {
                document.getElementById('manualPenerima').focus();
            }, 100);
        } else {
            // Switch back to search mode
            manualContainer.classList.add('hidden');
            this.innerHTML = 'Manual';
            this.classList.remove('bg-yellow-100', 'text-yellow-700');
            searchInput.placeholder = 'Ketik nama penerima...';
            searchInput.disabled = false;
            searchInput.focus();
        }
    });
    
    // Manual input change
    document.getElementById('manualPenerima')?.addEventListener('input', function() {
        const nama = this.value.trim();
        currentSelectedPenerima = { id: '', nama: nama, source: nama ? 'manual' : '' };
        updatePenerimaDisplay();

        const kata = nama.toLowerCase();
        const mirip = kata.length < 3 ? [] : pelanggans.filter(p => p.nama.toLowerCase().includes(kata)).slice(0, 4);
        isiTombol(document.getElementById('manualMirip'), mirip.map(p => tombolNama({ id: p.id, nama: p.nama }, 'terdaftar')));
    });
    
    // ================= KAMERA & GALERI FUNCTIONS =================
    
    window.openCameraPhone = function() {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        
        // Prioritize camera on mobile
        if ('mediaDevices' in navigator) {
            input.capture = 'environment';
        }
        
        input.onchange = function(e) {
            if (e.target.files && e.target.files[0]) {
                handleSelectedFile(e.target.files[0]);
            }
        };
        
        input.click();
    };
    
    window.openGallery = function() {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.multiple = false;
        
        input.onchange = function(e) {
            if (e.target.files && e.target.files[0]) {
                handleSelectedFile(e.target.files[0]);
            }
        };
        
        input.click();
    };
    
    function handleSelectedFile(file) {
        // Update hidden input
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);
        document.getElementById('mailingFotoInput').files = dataTransfer.files;
        
        // Show preview
        showFilePreview(file);
        
        // Trigger validation
        document.getElementById('mailingFotoInput').dispatchEvent(new Event('change'));
    }
    
    function showFilePreview(file) {
        const previewDiv = document.getElementById('fotoPreview');
        const previewImg = document.getElementById('fotoPreviewImage');
        const fileName = document.getElementById('fotoFileName');
        const fileSize = document.getElementById('fotoFileSize');
        
        // Set file info
        fileName.textContent = file.name;
        
        // Format size
        const sizeInMB = (file.size / (1024 * 1024)).toFixed(2);
        fileSize.textContent = sizeInMB + ' MB';
        
        // Preview image
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewDiv.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            previewDiv.classList.remove('hidden');
        }
    }
    
    window.removeFoto = function() {
        document.getElementById('mailingFotoInput').value = '';
        document.getElementById('fotoPreview').classList.add('hidden');
        document.getElementById('fotoPreviewImage').src = '';
        document.getElementById('fotoFileName').textContent = '';
        document.getElementById('fotoFileSize').textContent = '';
    };
    
    // ================= FORM VALIDATION =================
    document.getElementById('bulkCompleteForm')?.addEventListener('submit', function(e) {
        const fileInput = document.getElementById('mailingFotoInput');
        const penerimaNama = currentSelectedPenerima.nama;
        
        // Validate foto
        if (!fileInput.files || fileInput.files.length === 0) {
            e.preventDefault();
            alert('⚠️ Silakan upload foto bukti distribusi');
            return;
        }
        
        // Validate penerima
        if (!penerimaNama) {
            e.preventDefault();
            alert('⚠️ Silakan pilih atau masukkan nama penerima');
            return;
        }
        
        // Ensure hidden inputs are set
        document.getElementById('selectedPenerimaNama').value = penerimaNama;
        document.getElementById('selectedPenerimaId').value = currentSelectedPenerima.id;
        
        // Show loading
        const submitBtn = document.getElementById('submitBulkComplete');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Menyimpan...';
        submitBtn.disabled = true;
    });
    
    // ================= BULK MOVE =================
    document.getElementById('bulkMoveBtn')?.addEventListener('click', function() {
        if (selectedMailings.size === 0) return;
        
        const container = document.getElementById('hiddenMoveIdsContainer');
        container.innerHTML = '';
        
        [...selectedMailings.keys()].forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'mailing_ids[]';
            input.value = id;
            container.appendChild(input);
        });
        
        document.getElementById('bulkMoveModal').classList.remove('hidden');
    });
    
    document.getElementById('cancelBulkMove')?.addEventListener('click', function() {
        document.getElementById('bulkMoveModal').classList.add('hidden');
    });
    
    document.getElementById('bulkMoveForm')?.addEventListener('submit', function(e) {
        const submitBtn = document.getElementById('confirmBulkMove');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...';
        submitBtn.disabled = true;
    });
    
    // ================= MODAL CLOSE =================
    document.getElementById('cancelBulkComplete')?.addEventListener('click', function() {
        document.getElementById('bulkCompleteModal').classList.add('hidden');
        resetModal();
    });
    
    document.addEventListener('click', function(e) {
        if (e.target.id === 'bulkCompleteModal') {
            document.getElementById('bulkCompleteModal').classList.add('hidden');
            resetModal();
        }
        if (e.target.id === 'bulkMoveModal') {
            document.getElementById('bulkMoveModal').classList.add('hidden');
        }
        
        // Close search results when clicking outside
        const searchInput = document.getElementById('penerimaSearch');
        const resultsContainer = document.getElementById('penerimaResults');
        
        if (searchInput && resultsContainer && 
            !searchInput.contains(e.target) && 
            !resultsContainer.contains(e.target)) {
            resultsContainer.classList.add('hidden');
        }
    });
    
    // Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = ['bulkCompleteModal', 'bulkMoveModal'].map(id => document.getElementById(id)).find(m => !m.classList.contains('hidden'));
            if (modal) {
                modal.classList.add('hidden');
            } else if (selectedMailings.size > 0) {
                selectedMailings.clear();
                updateUI();
            }
            document.getElementById('penerimaResults').classList.add('hidden');
        }
    });
});
</script>
@include('mailing.partials.scanner')
@endpush
