@extends('layouts.app-sidebar')

@section('title', 'Barang Temuan')

@section('sidebar_navigation')
@include('founddesk.founddesk_sidebar')
@endsection

@push('styles')
@include('founddesk.founddesk_styles')
@endpush

@section('content')
@php
    $limit = \App\Http\Controllers\Founddesk\FounddeskController::STORAGE_LIMIT_DAYS;
    $tabs = ['' => 'Semua'] + collect($statuses)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])->all();
    $tabUrl = fn ($s) => route('founddesk.index', array_merge(request()->except(['status', 'page']), $s === '' ? [] : ['status' => $s]));
    $hasFilter = request()->hasAny(['category_id', 'location_id', 'condition_id', 'found_date_from', 'found_date_to']);
    $gauge = function ($p) use ($limit) {
        if (!$p['gauge']) return '';
        $cls = $p['days'] > $limit ? 'x' : ($p['days'] >= 21 ? 'w' : '');
        $w = min($p['days'] / $limit, 1) * 100;
        $txt = $p['days'] > $limit ? 'Lewat batas, ' . ($p['days'] - $limit) . ' hari' : $p['days'] . ' dari ' . $limit . ' hari';
        return '<div class="fd-gz ' . $cls . '"><i style="width:' . $w . '%"></i></div><div class="fd-gt ' . $cls . '">' . e($txt) . '</div>';
    };
@endphp

<div class="fd">
    @include('founddesk.founddesk_flash')
    <div class="fd-hd">
        <h1>Barang temuan</h1>
        <a href="{{ route('founddesk.create') }}" class="fd-btn"><i class="fas fa-plus"></i>Tambah barang</a>
    </div>

    <div class="fd-strip">
        <div><span>Tersedia</span><b>{{ $stats['tersedia'] ?? 0 }}</b></div>
        <div><span>Diserahkan</span><b>{{ $stats['diserahkan'] ?? 0 }}</b></div>
        <div><span>Lewat {{ $limit }} hari</span><b style="color:var(--amb)">{{ $stats['overdue'] ?? 0 }}</b></div>
    </div>

    <form method="GET" action="{{ route('founddesk.index') }}" style="display:flex;flex-direction:column;gap:12px">
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <div class="fd-bar">
            <label class="fd-srch"><i class="fas fa-search"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama barang, kode, atau penemu">
            </label>
            <button type="button" class="fd-btn gh" id="fdFltBtn"><i class="fas fa-sliders"></i>Filter</button>
            <a class="fd-btn gh" href="{{ route('founddesk.export', request()->query()) }}"><i class="fas fa-download"></i>CSV</a>
        </div>

        <div class="fd-flt" id="fdFlt" style="{{ $hasFilter ? '' : 'display:none' }}">
            <div><label>Kategori</label><select name="category_id"><option value="">Semua kategori</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div><label>Lokasi</label><select name="location_id"><option value="">Semua lokasi</option>@foreach($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
            <div><label>Kondisi</label><select name="condition_id"><option value="">Semua kondisi</option>@foreach($conditions as $c)<option value="{{ $c->id }}" @selected(request('condition_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div><label>Dari tanggal</label><input type="date" name="found_date_from" value="{{ request('found_date_from') }}"></div>
            <div><label>Sampai tanggal</label><input type="date" name="found_date_to" value="{{ request('found_date_to') }}"></div>
            <div class="act"><a class="fd-btn gh" href="{{ route('founddesk.index') }}">Reset</a><button class="fd-btn" type="submit">Terapkan</button></div>
        </div>
    </form>

    <nav class="fd-seg" aria-label="Status barang">
        @foreach($tabs as $key => $label)
            <a href="{{ $tabUrl($key) }}" class="{{ (string) request('status', '') === (string) $key ? 'on' : '' }}">{{ $label }}<small>{{ $key === '' ? ($stats['all'] ?? 0) : ($stats[$key] ?? 0) }}</small></a>
        @endforeach
    </nav>

    <div class="fd-split">
        <div class="fd-lst">
            {{-- DESKTOP / TABLET --}}
            <div class="fd-dsk">
                <table class="fd-tbl">
                    <thead><tr><th>Barang</th><th>Lokasi</th><th>Masa simpan</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($items as $item)
                        @php $p = $panel[$item->id]; @endphp
                        <tr data-id="{{ $item->id }}" tabindex="0">
                            <td><div class="fd-nm"><div class="fd-th">@if($p['photo'])<img src="{{ $p['photo'] }}" alt="" loading="lazy">@else<i class="fas fa-camera"></i>@endif</div>
                                <div><b>{{ $item->name }}</b><p class="fd-mt">{{ $item->item_code }}</p></div></div></td>
                            <td>{{ $p['location'] }}</td>
                            <td style="min-width:130px">@if($p['gauge']){!! $gauge($p) !!}@else<span class="fd-mt">Selesai</span>@endif</td>
                            <td><span class="fd-chip {{ $item->status }}">{{ ucfirst($item->status) }}</span>@if($p['overdue'])<br><span class="fd-chip w" style="margin-top:4px">Lewat {{ $limit }} hari</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{-- HP --}}
            <div class="fd-mob">
                @foreach($items as $item)
                    @php $p = $panel[$item->id]; @endphp
                    <button type="button" class="fd-it" data-id="{{ $item->id }}">
                        <div class="fd-th" style="width:54px;height:54px">@if($p['photo'])<img src="{{ $p['photo'] }}" alt="" loading="lazy">@else<i class="fas fa-camera"></i>@endif</div>
                        <div style="flex:1;min-width:0"><b style="font-size:14.5px">{{ $item->name }}</b>
                            <p class="fd-mt">{{ $item->item_code }}, {{ $p['location'] }}</p>
                            @if($p['gauge']){!! $gauge($p) !!}@else<div class="fd-gt">{{ ucfirst($item->status) }}</div>@endif
                        </div>
                        <i class="fas fa-chevron-right" style="color:var(--mut)"></i>
                    </button>
                @endforeach
            </div>

            @if($items->isEmpty())
                <div class="fd-empty">Tidak ada barang yang cocok. Ubah kata kunci, filter, atau pilih tab lain.</div>
            @endif
            @if($items->hasPages())<div class="fd-pg">{{ $items->links() }}</div>@endif
        </div>

        <aside class="fd-panel" id="fdPanel" aria-live="polite"></aside>
    </div>
</div>
<div class="fd-ov" id="fdOv"></div>

{{-- Batalkan penyerahan --}}
<div class="fd-mask" id="fdCancel">
    <form class="fd-sheet" method="POST" action="#" id="fdCancelForm" role="dialog" aria-label="Batalkan penyerahan" novalidate>
        @csrf @method('PATCH')
        <h3>Batalkan penyerahan</h3>
        <p class="fd-mt" style="margin:4px 0 14px">Barang kembali berstatus Tersedia dan stok dikembalikan. Pembatalan dicatat atas nama Anda.</p>
        <label class="fd-l" for="fdReason">Alasan pembatalan <em>*</em></label>
        <textarea id="fdReason" name="cancel_reason" class="fd-in" maxlength="500"></textarea>
        <div class="fd-foot" style="margin-top:16px;flex-direction:row-reverse">
            <button class="fd-btn sd" type="submit">Batalkan penyerahan</button>
            <button class="fd-btn gh" type="button" id="fdCancelBack">Kembali</button>
        </div>
    </form>
</div>

{{-- Preview foto --}}
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 items-center justify-center z-[80] p-4" style="display:none">
    <div class="relative w-full max-w-4xl max-h-screen">
        <button onclick="closeModal()" class="absolute top-2 right-2 z-10 bg-white rounded-full w-9 h-9 shadow-lg" aria-label="Tutup"><i class="fas fa-times text-gray-600"></i></button>
        <div class="bg-white rounded-lg overflow-hidden">
            <div class="p-3 border-b"><h3 id="modalTitle" class="font-semibold text-sm">Preview gambar</h3></div>
            <div class="p-3 flex items-center justify-center"><img id="modalImage" src="" alt="Preview" class="max-w-full max-h-[70vh] object-contain"></div>
            <div class="p-3 border-t flex justify-end"><a id="downloadLink" href="#" download class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm"><i class="fas fa-download mr-2"></i>Unduh</a></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const DATA = @json($panel);
    const panel = document.getElementById('fdPanel'), ov = document.getElementById('fdOv');
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const isMobile = () => window.matchMedia('(max-width:1023px)').matches;

    function gauge(p) {
        if (!p.gauge) return '';
        const cls = p.days > p.limit ? 'x' : (p.days >= 21 ? 'w' : '');
        const txt = p.days > p.limit ? `Lewat batas, ${p.days - p.limit} hari` : `${p.days} dari ${p.limit} hari`;
        return `<div class="fd-gz ${cls}"><i style="width:${Math.min(p.days / p.limit, 1) * 100}%"></i></div><div class="fd-gt ${cls}">${esc(txt)}</div>`;
    }
    const pic = (url, label) => url ? `<a href="#" data-img="${esc(url)}" data-title="${esc(label)}"><img src="${esc(url)}" alt="${esc(label)}"></a>` : `<a style="cursor:default">${esc(label)}</a>`;

    function render(id) {
        const p = DATA[id]; if (!p) return;
        const r = p.recipient;
        panel.innerHTML = `
          <button class="fd-x" type="button" aria-label="Tutup" id="fdClose"><i class="fas fa-times"></i></button>
          <div class="fd-ph">${p.photo ? `<img src="${esc(p.photo)}" alt="Foto barang" data-img="${esc(p.photo)}" data-title="${esc(p.name)}">` : '<i class="fas fa-camera fa-2x"></i>'}</div>
          <div><div class="fd-tt"><h2>${esc(p.name)}</h2><span class="fd-chip ${esc(p.status)}">${esc(p.status_label)}</span></div>
            <p class="fd-mt">${esc(p.code)}</p>${gauge(p)}${p.overdue ? '<span class="fd-chip w" style="margin-top:8px">Lewat ' + p.limit + ' hari</span>' : ''}</div>
          <dl class="fd-dl"><dt>Kategori</dt><dd>${esc(p.category)}</dd><dt>Lokasi ditemukan</dt><dd>${esc(p.location)}${p.location_detail ? '<br><span class="fd-mt">' + esc(p.location_detail) + '</span>' : ''}</dd>
            <dt>Tanggal ditemukan</dt><dd>${esc(p.found_date)}</dd><dt>Ditemukan oleh</dt><dd>${esc(p.found_by)}</dd><dt>Kondisi</dt><dd>${esc(p.condition)}</dd>
            <dt>Jumlah tersedia</dt><dd>${esc(p.stock)}</dd><dt>Deskripsi</dt><dd>${esc(p.description)}</dd></dl>
          ${r ? `<h3>Penerima</h3><dl class="fd-dl"><dt>Nama</dt><dd>${esc(r.name)}</dd><dt>No. identitas</dt><dd>${esc(r.id)}</dd><dt>Kontak</dt><dd>${esc(r.contact)}</dd><dt>Tanggal</dt><dd>${esc(r.date)}</dd></dl>
            <div class="fd-ps">${pic(r.idcard, 'Foto kartu identitas')}${pic(r.handover, 'Foto serah terima')}</div>` : ''}
          <h3>Riwayat</h3>
          <ol class="fd-tl">${p.log.map(e => `<li class="${e.bad ? 'bad' : ''}">${esc(e.t)}<small>${esc(e.s)}</small></li>`).join('')}${p.pending ? '<li class="pend">Menunggu penyerahan</li>' : ''}</ol>
          ${p.can_handover ? `<a class="fd-btn block" href="${esc(p.handover_url)}">Serahkan barang</a>` : ''}
          ${r ? `<a class="fd-btn gh block" href="${esc(r.detail_url)}">Detail penyerahan</a>` : ''}
          ${p.can_cancel ? `<button type="button" class="fd-btn dng block" data-cancel="${esc(p.cancel_url)}">Batalkan penyerahan</button>` : ''}`;
        document.querySelectorAll('.fd-tbl tbody tr').forEach(tr => tr.classList.toggle('sel', tr.dataset.id == id));
        const x = document.getElementById('fdClose'); if (x) x.onclick = closeSheet;
    }
    function openSheet() { panel.classList.add('open'); ov.classList.add('open'); }
    function closeSheet() { panel.classList.remove('open'); ov.classList.remove('open'); }
    ov.onclick = closeSheet;

    document.querySelectorAll('[data-id]').forEach(el => {
        const go = () => { render(el.dataset.id); if (isMobile()) openSheet(); };
        el.addEventListener('click', go);
        el.addEventListener('keydown', e => { if (e.key === 'Enter') go(); });
    });
    panel.addEventListener('click', e => {
        const c = e.target.closest('[data-cancel]');
        if (c) { openCancel(c.dataset.cancel); return; }
        const t = e.target.closest('[data-img]'); if (!t) return;
        e.preventDefault(); showImage(t.dataset.img, t.dataset.title);
    });

    const cm = document.getElementById('fdCancel'), cf = document.getElementById('fdCancelForm'), cr = document.getElementById('fdReason');
    function openCancel(url) { cf.action = url; cr.value = ''; cr.classList.remove('bad'); cf.querySelectorAll('.fd-err').forEach(x => x.remove()); cm.classList.add('open'); cr.focus(); }
    function closeCancel() { cm.classList.remove('open'); }
    document.getElementById('fdCancelBack').onclick = closeCancel;
    cm.addEventListener('click', e => { if (e.target === cm) closeCancel(); });
    cf.addEventListener('submit', e => {
        if (cr.value.trim().length < 5) {
            e.preventDefault(); cr.classList.add('bad');
            if (!cf.querySelector('.fd-err')) { const d = document.createElement('div'); d.className = 'fd-err'; d.textContent = 'Tulis alasan minimal 5 karakter'; cr.insertAdjacentElement('afterend', d); }
        }
    });

    const first = Object.keys(DATA)[0];
    if (first) { render(first); } else { panel.style.display = 'none'; }

    document.getElementById('fdFltBtn').addEventListener('click', () => {
        const f = document.getElementById('fdFlt'); f.style.display = f.style.display === 'none' ? '' : 'none';
    });

    window.showImage = (url, title) => {
        const m = document.getElementById('imageModal');
        document.getElementById('modalImage').src = url;
        document.getElementById('modalTitle').textContent = title || 'Preview gambar';
        document.getElementById('downloadLink').href = url;
        m.style.display = 'flex'; document.body.style.overflow = 'hidden';
    };
    window.closeModal = () => { document.getElementById('imageModal').style.display = 'none'; document.body.style.overflow = ''; };
    document.getElementById('imageModal').addEventListener('click', e => { if (e.target.id === 'imageModal') closeModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeModal(); closeSheet(); closeCancel(); } });
})();
</script>
@endpush
