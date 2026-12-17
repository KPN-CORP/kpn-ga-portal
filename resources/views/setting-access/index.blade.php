@extends('layouts.app-sidebar')
@section('title', 'Setting Access')

@push('styles')
@include('setting-access._style')
@endpush

@section('content')
@php
    $label = fn ($f) => ucwords(str_replace('_', ' ', $f));
    $isMe  = $username && $me !== null && (string) $username === (string) $me;
@endphp

<div class="w11 max-w-[1500px] mx-auto px-4 sm:px-6 py-6">

    <h1 style="font-size:28px;font-weight:600;line-height:1.2;">Setting akses user</h1>
    <p class="row-sub" style="margin:4px 0 16px;font-size:14px;">Atur akses dashboard dan menu. Saring user dengan Group, Area, atau Unit.</p>

    @if(session('success'))
        <div class="infobar ok mb-3" role="status"><svg width="16" height="16" viewBox="0 0 16 16"><circle cx="8" cy="8" r="8" fill="#107c10"/><path d="M4.5 8.2l2.3 2.3 4.7-4.8" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="infobar err mb-3" role="alert"><svg width="16" height="16" viewBox="0 0 16 16"><circle cx="8" cy="8" r="8" fill="#c42b1c"/><path d="M5.5 5.5l5 5m0-5l-5 5" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/></svg>{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="infobar err mb-3" role="alert">{{ $errors->first() }}</div>
    @endif

    {{-- MODE --}}
    <div class="pivot" role="tablist">
        <button type="button" id="tabSingle" class="on" role="tab">Per user</button>
        <button type="button" id="tabBulk" role="tab">Banyak user sekaligus</button>
        <a href="{{ route('setting.access.modul') }}">Akses khusus modul</a>
    </div>

    <div class="lay">
    {{-- ============ KIRI: FILTER + DAFTAR USER ============ --}}
    <aside class="side card">
        <div class="p-4 space-y-3">
            <div>
                <label class="flabel" for="filterGroup">Group company</label>
                <select id="filterGroup" class="field"></select>
            </div>
            <div>
                <label class="flabel" for="filterArea">Office area</label>
                <select id="filterArea" class="field"></select>
            </div>
            <div>
                <label class="flabel" for="filterUnit">Unit</label>
                <select id="filterUnit" class="field"></select>
            </div>
            <div class="flex gap-2">
                <input type="text" id="searchUser" class="field" placeholder="Cari nama / username..." autocomplete="off">
                <button id="resetFilter" type="button" class="btn" title="Reset filter">Reset</button>
            </div>
        </div>

        <div style="border-top:1px solid var(--w11-stroke);">
            <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 px-4 py-2" style="background:var(--w11-fill);font-size:13px;">
                <label id="bulkSelectAllWrap" class="hidden items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="bulkSelectAll" class="cb"> Pilih semua
                </label>
                <span id="bulkSelCount" class="hidden" style="font-weight:600;color:var(--w11-accent);"></span>
                <span id="resultCount" class="row-sub w-full" style="order:3;"></span>
            </div>
            <div id="userList" class="ulist"></div>
        </div>

        <div class="p-3" style="border-top:1px solid var(--w11-stroke);">
            <form id="exportAllForm" method="POST" action="{{ route('setting.access.exportAll') }}">
                @csrf
                <input type="hidden" name="usernames" id="exportUsernames">
                <input type="hidden" name="group" id="exportGroup">
                <input type="hidden" name="area" id="exportArea">
                <input type="hidden" name="unit" id="exportUnit">
                <input type="hidden" name="search" id="exportSearch">
                <button type="submit" id="exportAllBtn" class="btn" style="width:100%;justify-content:center;">Export hasil filter</button>
            </form>
        </div>
    </aside>

    {{-- ============ KANAN: PENGATURAN AKSES ============ --}}
    <div class="min-w-0">
    {{-- ================= MODE: PER USER ================= --}}
    <div id="paneSingle">
    @if($username)
    <form method="POST" action="{{ route('setting.access.store') }}" id="singleForm">
        @csrf
        <input type="hidden" name="username" value="{{ $username }}">

        <div class="card mb-4 flex items-center gap-3 p-4">
            <div class="avatar" style="width:44px;height:44px;font-size:15px;">{{ strtoupper(collect(preg_split('/\s+/', trim(preg_replace('/\(.*\)/', '', $selectedUserName))))->filter()->take(2)->map(fn($w) => mb_substr($w, 0, 1))->implode('') ?: '?') }}</div>
            <div class="min-w-0">
                <div style="font-size:16px;font-weight:600;" class="truncate">{{ $selectedUserName }}</div>
                <div class="row-sub">Mengatur akses user ini{{ $isMe ? ' · ini akun Anda sendiri' : '' }}</div>
            </div>
            <a href="{{ route('setting.access.export', ['username' => $username]) }}" class="btn ml-auto">Export user ini</a>
        </div>

        @if($isMe)
            <div class="infobar warn mb-4">Akses "Settingan" untuk akun Anda sendiri dikunci aktif agar Anda tidak terkunci dari halaman ini.</div>
        @endif

        <input type="text" class="field pane-filter" placeholder="Cari akses atau modul..." aria-label="Cari akses atau modul">
        <div class="acc-grid mb-4">
        @foreach($kelompok as $modul => $sec)
        <div class="card exp mb-4" data-section="{{ $modul }}" data-judul="{{ strtolower($sec['judul']) }}">
            <div class="exp-head">
                <button type="button" class="exp-toggle" aria-expanded="true">
                    <svg class="chev" width="14" height="14" viewBox="0 0 14 14"><path d="M3 5l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>
                        <span style="font-size:15px;font-weight:600;display:block;">{{ $sec['judul'] }}</span>
                        <span class="row-sub sec-count"></span>
                    </span>
                </button>
                <label class="w11-switch" title="Aktifkan / matikan semua">
                    <span class="state master-state">Off</span>
                    <input type="checkbox" class="master-switch" aria-label="Semua {{ $sec['judul'] }}">
                    <span class="track"><span class="thumb"></span></span>
                </label>
            </div>
            <div class="exp-body">
                @foreach($sec['kolom'] as [$jenis, $f])
                    @php $on = !empty(($jenis === 'dash' ? $dashData : $menuData)->{$f} ?? null); $locked = $isMe && $jenis==='dash' && $f==='settingan'; @endphp
                    <div class="row access-row" data-name="{{ strtolower($label($f)) }}">
                        <div>
                            <div class="row-title">{{ $label($f) }}<span class="jenis">{{ $jenis === 'dash' ? 'Dashboard' : 'Menu' }}</span></div>
                            @if($locked)<div class="row-sub">Dikunci aktif untuk akun sendiri</div>@endif
                        </div>
                        <label class="w11-switch">
                            <span class="state">{{ $on || $locked ? 'On' : 'Off' }}</span>
                            <input type="checkbox" class="access-switch" name="{{ $jenis }}[{{ $f }}]" value="1"
                                   {{ $on || $locked ? 'checked' : '' }} {{ $locked ? 'disabled' : '' }}
                                   data-initial="{{ $on || $locked ? 1 : 0 }}">
                            <span class="track"><span class="thumb"></span></span>
                        </label>
                    </div>
                @endforeach
            </div>{{-- /exp-body --}}
        </div>{{-- /card --}}
        @endforeach
        </div>{{-- /acc-grid --}}

        <div class="savebar">
            <span id="dirtyText" class="row-sub" style="font-size:13px;">Belum ada perubahan</span>
            <div class="flex gap-2">
                <button type="button" id="undoBtn" class="btn" disabled>Batalkan perubahan</button>
                <button type="submit" id="saveBtn" class="btn btn-accent" disabled>Simpan</button>
            </div>
        </div>
    </form>
    @else
        <div class="card p-8 text-center row-sub" style="font-size:14px;">Pilih user dari daftar di atas untuk mengatur aksesnya.</div>
    @endif
    </div>

    {{-- ================= MODE: BANYAK USER ================= --}}
    <div id="paneBulk" class="hidden">
        <form method="POST" action="{{ route('setting.access.bulk') }}" id="bulkForm">
            @csrf
            <input type="hidden" name="usernames" id="bulkUsernames">

            <div class="infobar warn mb-4">
                <span>Centang user di daftar atas. Untuk tiap akses pilih <b>Biarkan</b> (tidak diubah), <b>On</b>, atau <b>Off</b>. Hanya akses yang diset On/Off yang akan diubah.</span>
            </div>

            <input type="text" class="field pane-filter" placeholder="Cari akses atau modul..." aria-label="Cari akses atau modul">
            <div class="acc-grid mb-4">
            @foreach($kelompok as $modul => $sec)
            <div class="card exp mb-4" data-bulk-section="{{ $modul }}" data-judul="{{ strtolower($sec['judul']) }}">
                <div class="exp-head">
                    <button type="button" class="exp-toggle" aria-expanded="true">
                        <svg class="chev" width="14" height="14" viewBox="0 0 14 14"><path d="M3 5l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span style="font-size:15px;font-weight:600;">{{ $sec['judul'] }}</span>
                    </button>
                    <div class="flex items-center gap-2" style="font-size:13px;">
                        <span class="row-sub">Set semua:</span>
                        <button type="button" class="btn bulk-all" data-val="1">On</button>
                        <button type="button" class="btn bulk-all" data-val="0">Off</button>
                        <button type="button" class="btn bulk-all" data-val="keep">Biarkan</button>
                    </div>
                </div>
                <div class="exp-body">
                    @foreach($sec['kolom'] as [$jenis, $f])
                        <div class="row access-row" data-name="{{ strtolower($label($f)) }}">
                            <div class="row-title">{{ $label($f) }}<span class="jenis">{{ $jenis === 'dash' ? 'Dashboard' : 'Menu' }}</span></div>
                            <div class="seg" role="radiogroup" aria-label="{{ $label($f) }}">
                                @foreach(['keep'=>'Biarkan','1'=>'On','0'=>'Off'] as $v=>$t)
                                    <label><input type="radio" name="{{ $jenis }}[{{ $f }}]" value="{{ $v }}" {{ $v==='keep'?'checked':'' }}><span>{{ $t }}</span></label>
                                @endforeach
                            </div>{{-- /seg --}}
                        </div>{{-- /row --}}
                    @endforeach
                </div>{{-- /exp-body --}}
            </div>{{-- /card --}}
            @endforeach
            </div>{{-- /acc-grid --}}

            <div class="savebar">
                <span id="bulkInfo" class="row-sub" style="font-size:13px;">Belum ada user dipilih</span>
                <button type="button" id="bulkApplyBtn" class="btn btn-accent" disabled>Terapkan ke user terpilih</button>
            </div>
        </form>
    </div>
    </div>{{-- /kanan --}}
    </div>{{-- /lay --}}
</div>

{{-- Dialog konfirmasi bulk --}}
<div class="w11 w11-dialog" id="bulkDialog" role="dialog" aria-modal="true" aria-labelledby="bulkDialogTitle">
    <div class="box">
        <div class="body">
            <div id="bulkDialogTitle" style="font-size:20px;font-weight:600;margin-bottom:10px;">Terapkan perubahan akses?</div>
            <div id="bulkDialogText" style="font-size:14px;color:#444;"></div>
        </div>
        <div class="foot">
            <button type="button" class="btn btn-accent" id="bulkConfirm">Terapkan</button>
            <button type="button" class="btn" id="bulkCancel">Batal</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
const users    = @json($users);
const current  = @json($username);
const ME       = @json($me);
const BATCH    = 50;

const $ = (s, r=document) => r.querySelector(s);
const $$ = (s, r=document) => [...r.querySelectorAll(s)];

const input = $('#searchUser'), list = $('#userList');
const fGroup = $('#filterGroup'), fArea = $('#filterArea'), fUnit = $('#filterUnit');
let mode = 'single';
let shown = 0;
let filtered = [];
const picked = new Set();

// ---------- filter bertingkat ----------
// Pilihan Group / Area / Unit saling mengikuti: opsi hanya yang masih ada di hasil filter lain.
const FACETS = [
    { el: fGroup, field: 'group_company', all: 'Semua Group Company' },
    { el: fArea,  field: 'office_area',   all: 'Semua Office Area' },
    { el: fUnit,  field: 'unit',          all: 'Semua Unit' },
];

function matchOthers(u, skipField) {
    return FACETS.every(f => f.field === skipField || !f.el.value || u[f.field] === f.el.value);
}

function buildFacets() {
    // dua putaran: kalau pilihan lain jadi tidak valid, di-reset lalu opsi dihitung ulang
    for (let round = 0; round < 2; round++) {
        let reset = false;
        FACETS.forEach(f => {
            const counts = new Map();
            users.forEach(u => {
                const v = u[f.field];
                if (v && matchOthers(u, f.field)) counts.set(v, (counts.get(v) || 0) + 1);
            });
            if (f.el.value && !counts.has(f.el.value)) { f.el.value = ''; reset = true; }
        });
        if (!reset) break;
    }
    FACETS.forEach(f => {
        const counts = new Map();
        users.forEach(u => {
            const v = u[f.field];
            if (v && matchOthers(u, f.field)) counts.set(v, (counts.get(v) || 0) + 1);
        });
        const cur = f.el.value;
        f.el.innerHTML = '';
        f.el.add(new Option(f.all, ''));
        [...counts.keys()].sort((a, b) => String(a).localeCompare(String(b))).forEach(v => {
            f.el.add(new Option(v + ' (' + counts.get(v) + ')', v));
        });
        f.el.value = cur;
    });
}

function getFiltered() {
    const q = input.value.toLowerCase().trim();
    return users.filter(x =>
        FACETS.every(f => !f.el.value || x[f.field] === f.el.value) &&
        (!q || ((x.nama_pelanggan || '') + ' ' + (x.username_pelanggan || '')).toLowerCase().includes(q))
    );
}

function initials(n) {
    const p = String(n || '?').trim().split(/\s+/);
    return ((p[0] || '?').charAt(0) + (p.length > 1 ? p[1].charAt(0) : '')).toUpperCase();
}

function makeItem(u) {
    const row = document.createElement('div');
    row.className = 'uitem' + (mode==='single' && u.username_pelanggan === current ? ' sel' : '');
    row.dataset.u = u.username_pelanggan;

    if (mode === 'bulk') {
        const cb = document.createElement('input');
        cb.type = 'checkbox'; cb.className = 'cb';
        cb.checked = picked.has(u.username_pelanggan);
        cb.addEventListener('click', e => e.stopPropagation());
        cb.addEventListener('change', () => { toggleUser(u.username_pelanggan, cb.checked); });
        row.appendChild(cb);
    }
    const av = document.createElement('div'); av.className = 'avatar'; av.textContent = initials(u.nama_pelanggan);
    const box = document.createElement('div'); box.className = 'min-w-0';
    const t = document.createElement('div'); t.style.fontSize = '14px'; t.className = 'truncate';
    t.textContent = u.nama_pelanggan || '-';
    const s = document.createElement('div'); s.className = 'row-sub truncate';
    s.textContent = [u.username_pelanggan, u.group_company, u.office_area, u.unit].filter(Boolean).join(' • ');
    box.append(t, s); row.append(av, box);

    row.addEventListener('click', () => {
        if (mode === 'single') {
            if (u.username_pelanggan === current) return;
            if (!confirmLeave()) return;
            const qs = new URLSearchParams({ username: u.username_pelanggan });
            if (fGroup.value) qs.set('g', fGroup.value);
            if (fArea.value)  qs.set('a', fArea.value);
            if (fUnit.value)  qs.set('u', fUnit.value);
            if (input.value.trim()) qs.set('q', input.value.trim());
            window.location = '?' + qs.toString();
        } else {
            const cb = $('.cb', row); cb.checked = !cb.checked; toggleUser(u.username_pelanggan, cb.checked);
        }
    });
    return row;
}

function renderMore() {
    const frag = document.createDocumentFragment();
    filtered.slice(shown, shown + BATCH).forEach(u => frag.appendChild(makeItem(u)));
    shown = Math.min(filtered.length, shown + BATCH);
    $('.more-btn', list)?.remove();
    list.appendChild(frag);
    if (shown < filtered.length) {
        const b = document.createElement('div');
        b.className = 'more-btn p-3 text-center';
        b.innerHTML = '<button type="button" class="btn">Tampilkan lebih banyak</button>';
        $('button', b).onclick = renderMore;
        list.appendChild(b);
    }
    refreshCounts();
}

function renderList() {
    filtered = getFiltered();
    list.innerHTML = ''; shown = 0; list.scrollTop = 0;
    if (!filtered.length) {
        list.innerHTML = '<div class="p-6 text-center row-sub" style="font-size:14px;">Tidak ada user yang cocok.</div>';
    } else {
        renderMore();
    }
    refreshCounts();
}

function refreshCounts() {
    $('#resultCount').textContent = filtered.length + ' user cocok' + (shown < filtered.length ? ' · menampilkan ' + shown : '');
    if (mode === 'bulk') {
        const all = $('#bulkSelectAll');
        const inFilter = filtered.filter(u => picked.has(u.username_pelanggan)).length;
        all.checked = filtered.length > 0 && inFilter === filtered.length;
        all.indeterminate = inFilter > 0 && inFilter < filtered.length;
        $('#bulkSelCount').textContent = picked.size + ' dipilih';
        const info = $('#bulkInfo');
        info.textContent = picked.size ? picked.size + ' user dipilih' : 'Belum ada user dipilih';
        $('#bulkApplyBtn').disabled = picked.size === 0;
    }
}

function toggleUser(u, on) { on ? picked.add(u) : picked.delete(u); refreshCounts(); }

['input'].forEach(ev => input.addEventListener(ev, renderList));
[fGroup, fArea, fUnit].forEach(el => el.addEventListener('change', () => { buildFacets(); renderList(); }));
$('#resetFilter').addEventListener('click', () => { fGroup.value = fArea.value = fUnit.value = input.value = ''; buildFacets(); renderList(); input.focus(); });

// ---------- mode ----------
function setMode(m) {
    mode = m;
    $('#tabSingle').classList.toggle('on', m==='single');
    $('#tabBulk').classList.toggle('on', m==='bulk');
    $('#paneSingle').classList.toggle('hidden', m!=='single');
    $('#paneBulk').classList.toggle('hidden', m!=='bulk');
    $('#bulkSelectAllWrap').classList.toggle('hidden', m!=='bulk');
    $('#bulkSelectAllWrap').classList.toggle('flex', m==='bulk');
    $('#bulkSelCount').classList.toggle('hidden', m!=='bulk');
    renderList();
}
$('#tabSingle').onclick = () => setMode('single');
$('#tabBulk').onclick   = () => setMode('bulk');

$('#bulkSelectAll').addEventListener('change', e => {
    filtered.forEach(u => e.target.checked ? picked.add(u.username_pelanggan) : picked.delete(u.username_pelanggan));
    $$('.uitem .cb', list).forEach(cb => cb.checked = e.target.checked);
    refreshCounts();
});

// ---------- export hasil filter ----------
$('#exportAllForm').addEventListener('submit', e => {
    e.preventDefault();
    const f = getFiltered();
    if (!f.length) { alert('Tidak ada user yang sesuai filter.'); return; }
    $('#exportUsernames').value = JSON.stringify(f.map(u => u.username_pelanggan));
    $('#exportGroup').value = fGroup.value; $('#exportArea').value = fArea.value;
    $('#exportUnit').value = fUnit.value;   $('#exportSearch').value = input.value.trim();
    e.target.submit();
});

// ---------- expander (dipakai di kedua mode) ----------
$$('.exp').forEach(card => {
    $('.exp-toggle', card).addEventListener('click', function () {
        card.classList.toggle('closed');
        this.setAttribute('aria-expanded', !card.classList.contains('closed'));
    });
});

// ---------- cari akses: cocok nama akses, atau nama modul (seluruh isinya tampil) ----------
$$('.pane-filter').forEach(sf => sf.addEventListener('input', () => {
    const q = sf.value.toLowerCase().trim();
    $$('.exp', sf.parentElement).forEach(card => {
        const semua = !q || card.dataset.judul.includes(q);
        let ada = false;
        $$('.access-row', card).forEach(r => {
            const cocok = semua || r.dataset.name.includes(q);
            r.style.display = cocok ? '' : 'none';
            ada = ada || cocok;
        });
        card.style.display = ada ? '' : 'none';
    });
}));
// Enter di kotak cari tidak boleh ikut menyimpan form
$$('.pane-filter').forEach(sf => sf.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); }));

// ---------- MODE PER USER: switch, master, dirty ----------
const singleForm = $('#singleForm');
let dirty = false;
function confirmLeave() { return !dirty || confirm('Ada perubahan yang belum disimpan. Tetap pindah user?'); }

if (singleForm) {
    const switches = () => $$('.access-switch', singleForm);

    function syncRow(sw) { $('.state', sw.closest('.w11-switch')).textContent = sw.checked ? 'On' : 'Off'; }

    function syncSections() {
        $$('.exp[data-section]', singleForm).forEach(card => {
            const sws = $$('.access-switch', card);
            const on  = sws.filter(s => s.checked).length;
            $('.sec-count', card).textContent = on + ' dari ' + sws.length + ' aktif';
            const m = $('.master-switch', card);
            const editable = sws.filter(s => !s.disabled);
            m.checked = editable.length > 0 && editable.every(s => s.checked);
            $('.master-state', card).textContent = m.checked ? 'On' : 'Off';
        });
    }

    function syncDirty() {
        const n = switches().filter(s => (s.checked ? 1 : 0) !== Number(s.dataset.initial)).length;
        dirty = n > 0;
        $('#dirtyText').textContent = dirty ? n + ' perubahan belum disimpan' : 'Belum ada perubahan';
        $('#saveBtn').disabled = !dirty;
        $('#undoBtn').disabled = !dirty;
    }

    switches().forEach(sw => sw.addEventListener('change', () => { syncRow(sw); syncSections(); syncDirty(); }));

    $$('.master-switch', singleForm).forEach(m => m.addEventListener('change', () => {
        const card = m.closest('.exp');
        // hanya baris yang terlihat (hasil pencarian) & tidak terkunci
        $$('.access-row', card).filter(r => r.style.display !== 'none').forEach(r => {
            const sw = $('.access-switch', r);
            if (!sw.disabled) { sw.checked = m.checked; syncRow(sw); }
        });
        syncSections(); syncDirty();
    }));

    $('#undoBtn').addEventListener('click', () => {
        switches().forEach(s => { if (!s.disabled) { s.checked = !!Number(s.dataset.initial); syncRow(s); } });
        syncSections(); syncDirty();
    });

    singleForm.addEventListener('submit', () => {
        dirty = false;
        [['g', fGroup.value], ['a', fArea.value], ['u', fUnit.value], ['q', input.value.trim()]].forEach(([k, val]) => {
            if (!val) return;
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = k; h.value = val;
            singleForm.appendChild(h);
        });
    });
    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    syncSections(); syncDirty();
}

// ---------- MODE BANYAK USER ----------
$$('.bulk-all').forEach(b => b.addEventListener('click', () => {
    const card = b.closest('.exp');
    $$('.access-row', card).filter(r => r.style.display !== 'none').forEach(r => {
        const radio = r.querySelector('input[value="' + b.dataset.val + '"]');
        if (radio) radio.checked = true;
    });
}));

const dlg = $('#bulkDialog');
$('#bulkApplyBtn').addEventListener('click', () => {
    const f = $('#bulkForm');
    let on = 0, off = 0;
    $$('input[type=radio]:checked', f).forEach(r => { if (r.value === '1') on++; else if (r.value === '0') off++; });
    if (!on && !off) {
        $('#bulkDialogText').textContent = 'Belum ada akses yang diubah. Set minimal satu akses ke On atau Off.';
        $('#bulkConfirm').style.display = 'none';
    } else {
        $('#bulkDialogText').innerHTML = '';
        const p = document.createElement('p');
        p.textContent = on + ' akses akan diaktifkan dan ' + off + ' akses akan dimatikan untuk ' + picked.size + ' user. Akses yang berstatus "Biarkan" tidak berubah.';
        $('#bulkDialogText').appendChild(p);
        $('#bulkConfirm').style.display = '';
    }
    dlg.classList.add('open');
});
$('#bulkCancel').onclick = () => dlg.classList.remove('open');
dlg.addEventListener('click', e => { if (e.target === dlg) dlg.classList.remove('open'); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') dlg.classList.remove('open'); });
$('#bulkConfirm').addEventListener('click', () => {
    $('#bulkUsernames').value = JSON.stringify([...picked]);
    $('#bulkForm').submit();
});

// pulihkan filter dari URL (setelah pilih user / simpan), lalu tampilkan user terpilih
buildFacets();
(function restoreFromUrl() {
    const qs = new URLSearchParams(location.search);
    [['g', fGroup], ['a', fArea], ['u', fUnit]].forEach(([k, el]) => {
        const val = qs.get(k);
        if (val && [...el.options].some(o => o.value === val)) { el.value = val; buildFacets(); }
    });
    if (qs.get('q')) input.value = qs.get('q');
})();
renderList();
if (current) {
    let guard = 0;
    while (!list.querySelector('.uitem.sel') && shown < filtered.length && guard++ < 200) renderMore();
    // hanya daftar yang digulir; scrollIntoView ikut menggeser halaman sehingga tab tertutup bilah judul
    const sel = list.querySelector('.uitem.sel');
    if (sel) list.scrollTop += sel.getBoundingClientRect().top - list.getBoundingClientRect().top - (list.clientHeight - sel.offsetHeight) / 2;
}
})();
</script>
@endpush
