@extends('layouts.app-sidebar')

@section('title', 'Detail Penyerahan')

@section('sidebar_navigation')
@include('founddesk.founddesk_sidebar')
@endsection

@push('styles')
@include('founddesk.founddesk_styles')
@endpush

@section('content')
@php
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('d M Y') : '-';
    $item = $disposition->item;
    $cancelled = $disposition->status === 'dibatalkan';
@endphp
<div class="fd">
    @include('founddesk.founddesk_flash')

    <div class="fd-hd">
        <a class="fd-btn gh" href="{{ route('founddesk.index') }}" aria-label="Kembali"><i class="fas fa-chevron-left"></i></a>
        <h1>{{ $disposition->disposition_no }}</h1>
        <span class="fd-chip {{ $cancelled ? 'kadaluarsa' : 'diserahkan' }}">{{ $cancelled ? 'Dibatalkan' : 'Diserahkan' }}</span>
        <button class="fd-btn gh fd-noprint" type="button" onclick="window.print()"><i class="fas fa-print"></i>Cetak</button>
    </div>

    <div class="fd-g2">
        <div class="fd-sec">
            <h3 style="margin:0">Barang</h3>
            <dl class="fd-dl">
                <dt>Kode</dt><dd>{{ $item->item_code ?? '-' }}</dd>
                <dt>Nama</dt><dd>{{ $item->name ?? '-' }}</dd>
                <dt>Jumlah</dt><dd>{{ $disposition->quantity }} {{ $item->unit ?: 'pcs' }}</dd>
                <dt>Lokasi ditemukan</dt><dd>{{ $item->location->name ?? '-' }}</dd>
                <dt>Tanggal ditemukan</dt><dd>{{ $fmt($item->found_date ?? null) }}</dd>
            </dl>
            @if($item)<a class="fd-btn gh fd-noprint" href="{{ route('founddesk.index', ['search' => $item->item_code]) }}">Lihat di daftar barang</a>@endif
        </div>

        <div class="fd-sec">
            <h3 style="margin:0">Penerima</h3>
            <dl class="fd-dl">
                <dt>Nama</dt><dd>{{ $disposition->recipient_name }}</dd>
                <dt>No. identitas</dt><dd>{{ $disposition->recipient_id ?: '-' }}</dd>
                <dt>Kontak</dt><dd>{{ $disposition->recipient_contact ?: '-' }}</dd>
                <dt>Tanggal penyerahan</dt><dd>{{ $fmt($disposition->disposition_date) }}</dd>
                <dt>Petugas</dt><dd>{{ $disposition->creator->name ?? '-' }}</dd>
                @if($disposition->notes)<dt>Catatan</dt><dd>{{ $disposition->notes }}</dd>@endif
            </dl>
        </div>
    </div>

    @if($cancelled)
        <div class="fd-ng">
            <b>Penyerahan dibatalkan</b><br>
            Alasan: {{ $disposition->cancel_reason ?: '-' }}<br>
            <span class="fd-mt">{{ $disposition->canceller->name ?? '-' }}, {{ $fmt($disposition->cancelled_at ?? $disposition->updated_at) }}</span>
        </div>
    @endif

    <div class="fd-sec">
        <h3 style="margin:0">Foto</h3>
        <div class="fd-pics">
            @if($disposition->id_card_photo)<figure><img src="{{ route('founddesk.disposition.photo', [$disposition->id, 'idcard']) }}" alt="Foto kartu identitas" data-img onclick="showImage(this.src, 'Foto kartu identitas')"><figcaption>Kartu identitas</figcaption></figure>@endif
            @if($disposition->handover_photo)<figure><img src="{{ route('founddesk.disposition.photo', [$disposition->id, 'handover']) }}" alt="Foto serah terima" onclick="showImage(this.src, 'Foto serah terima')"><figcaption>Serah terima</figcaption></figure>@endif
            @if($item && $item->photo)<figure><img src="{{ route('founddesk.photo', $item->id) }}" alt="Foto barang" onclick="showImage(this.src, 'Foto barang')"><figcaption>Barang</figcaption></figure>@endif
            @if(!$disposition->id_card_photo && !$disposition->handover_photo && !($item && $item->photo))<p class="fd-mt">Tidak ada foto.</p>@endif
        </div>
    </div>

    @if(!$cancelled)
        <div class="fd-foot fd-noprint" style="flex-direction:row">
            <button class="fd-btn dng" type="button" id="fdOpenCancel" style="flex:none">Batalkan penyerahan</button>
        </div>
    @endif
</div>

<div class="fd-mask" id="fdCancel">
    <form class="fd-sheet" method="POST" action="{{ route('founddesk.disposition.cancel', $disposition->id) }}" id="fdCancelForm" role="dialog" aria-label="Batalkan penyerahan" novalidate>
        @csrf @method('PATCH')
        <h3>Batalkan penyerahan</h3>
        <p class="fd-mt" style="margin:4px 0 14px">Barang kembali berstatus Tersedia dan stok dikembalikan. Pembatalan dicatat atas nama Anda.</p>
        <label class="fd-l" for="fdReason">Alasan pembatalan <em>*</em></label>
        <textarea id="fdReason" name="cancel_reason" class="fd-in" maxlength="500">{{ old('cancel_reason') }}</textarea>
        @error('cancel_reason')<div class="fd-err">{{ $message }}</div>@enderror
        <div class="fd-foot" style="margin-top:16px;flex-direction:row-reverse">
            <button class="fd-btn sd" type="submit">Batalkan penyerahan</button>
            <button class="fd-btn gh" type="button" id="fdCancelBack">Kembali</button>
        </div>
    </form>
</div>

<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 items-center justify-center z-[80] p-4" style="display:none">
    <div class="relative w-full max-w-4xl max-h-screen">
        <button onclick="closeModal()" class="absolute top-2 right-2 z-10 bg-white rounded-full w-9 h-9 shadow-lg" aria-label="Tutup"><i class="fas fa-times text-gray-600"></i></button>
        <div class="bg-white rounded-lg overflow-hidden">
            <div class="p-3 border-b"><h3 id="modalTitle" class="font-semibold text-sm">Preview gambar</h3></div>
            <div class="p-3 flex items-center justify-center"><img id="modalImage" src="" alt="Preview" class="max-w-full max-h-[70vh] object-contain"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const cm = document.getElementById('fdCancel'), cf = document.getElementById('fdCancelForm'), cr = document.getElementById('fdReason');
    const open = () => { cm.classList.add('open'); cr.focus(); }, close = () => cm.classList.remove('open');
    document.getElementById('fdOpenCancel')?.addEventListener('click', open);
    document.getElementById('fdCancelBack').onclick = close;
    cm.addEventListener('click', e => { if (e.target === cm) close(); });
    @if($errors->has('cancel_reason')) open(); @endif
    cf.addEventListener('submit', e => {
        if (cr.value.trim().length < 5) {
            e.preventDefault(); cr.classList.add('bad');
            if (!cf.querySelector('.fd-err')) { const d = document.createElement('div'); d.className = 'fd-err'; d.textContent = 'Tulis alasan minimal 5 karakter'; cr.insertAdjacentElement('afterend', d); }
        }
    });
    window.showImage = (url, title) => {
        const m = document.getElementById('imageModal');
        document.getElementById('modalImage').src = url;
        document.getElementById('modalTitle').textContent = title || 'Preview gambar';
        m.style.display = 'flex'; document.body.style.overflow = 'hidden';
    };
    window.closeModal = () => { document.getElementById('imageModal').style.display = 'none'; document.body.style.overflow = ''; };
    document.getElementById('imageModal').addEventListener('click', e => { if (e.target.id === 'imageModal') closeModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeModal(); close(); } });
})();
</script>
@endpush
