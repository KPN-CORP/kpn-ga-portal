@extends('layouts.app-sidebar')
@section('title', 'Setting Access')

@push('styles')
<style>
    /* Lebar penuh: kurangi padding bawaan <main> khusus halaman ini */
    main { padding-left: .75rem !important; padding-right: .75rem !important; }
    .scroll-thin { scrollbar-width: thin; }
</style>
@endpush

@section('content')
@php
    $skipDash = ['id_access', 'username_access', 'bu_access'];
    $skipMenu = ['id', 'username'];

    // Kolom bisa datang sebagai objek (SHOW COLUMNS -> ->Field), array, atau string nama kolom.
    $fieldOf = function ($c) {
        if (is_object($c)) return (string) ($c->Field ?? $c->field ?? (array_values((array) $c)[0] ?? ''));
        if (is_array($c))  return (string) ($c['Field'] ?? $c['field'] ?? (array_values($c)[0] ?? ''));
        return (string) $c;
    };
    $dashList = collect($dashCols)->map($fieldOf)->filter()->reject(fn($f) => in_array($f, $skipDash))->values();
    $menuList = collect($menuCols)->map($fieldOf)->filter()->reject(fn($f) => in_array($f, $skipMenu))->values();

    $sel     = $username ? $users->firstWhere('username_pelanggan', $username) : null;
    $selName = $sel->nama_pelanggan ?? $username;
    $selInit = strtoupper(mb_substr(preg_replace('/\s+/', '', (string) $selName), 0, 2));

    $sections = [
        ['key' => 'dash', 'title' => 'Dashboard', 'icon' => 'fa-chart-pie',  'cols' => $dashList, 'data' => $dashData, 'field' => 'dash'],
        ['key' => 'menu', 'title' => 'Menu',      'icon' => 'fa-table-list', 'cols' => $menuList, 'data' => $menuData, 'field' => 'menu'],
    ];
@endphp

<div class="w-full">

    {{-- JUDUL + EXPORT ALL --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Setting Akses User</h1>
            <p class="text-xs text-gray-500">Pilih berjenjang: Group → Area → Unit → User, lalu atur akses di kanan.</p>
        </div>

        <form id="exportAllForm" method="POST" action="{{ route('setting.access.exportAll') }}">
            @csrf
            <input type="hidden" name="usernames" id="exportUsernames">
            <input type="hidden" name="group" id="exportGroup">
            <input type="hidden" name="area" id="exportArea">
            <input type="hidden" name="unit" id="exportUnit">
            <input type="hidden" name="search" id="exportSearch">
            <button type="submit" id="exportAllBtn"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                <i class="fas fa-file-export text-gray-500"></i>
                Export user terfilter
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-3 flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-2.5 text-sm text-green-800">
            <i class="fas fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-3 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-800">
            <i class="fas fa-circle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[300px_minmax(0,1fr)] gap-3 items-start">

        {{-- ================= PANEL KIRI: FILTER BERJENJANG ================= --}}
        <aside id="pickerPane"
               class="{{ $username ? 'hidden lg:block' : '' }} lg:sticky lg:top-2 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between px-3 pt-3">
                <h2 class="text-sm font-semibold text-gray-800">Pilih user</h2>
                <button id="resetFilter" type="button" class="text-xs text-blue-600 hover:underline">Reset</button>
            </div>

            <div class="space-y-2 p-3">
                <label class="block">
                    <span class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-gray-500">
                        <b class="flex h-4 w-4 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">1</b> Group Company
                    </span>
                    <select id="filterGroup" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"></select>
                </label>
                <label class="block">
                    <span class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-gray-500">
                        <b class="flex h-4 w-4 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">2</b> Office Area
                    </span>
                    <select id="filterArea" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"></select>
                </label>
                <label class="block">
                    <span class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-gray-500">
                        <b class="flex h-4 w-4 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">3</b> Unit
                    </span>
                    <select id="filterUnit" class="w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"></select>
                </label>
                <label class="block">
                    <span class="mb-1 flex items-center gap-1.5 text-[11px] font-medium text-gray-500">
                        <b class="flex h-4 w-4 items-center justify-center rounded-full bg-blue-600 text-[10px] text-white">4</b> User
                    </span>
                    <span class="relative block">
                        <i class="fas fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                        <input type="text" id="searchUser" placeholder="Cari nama / username..." autocomplete="off"
                               class="w-full rounded-lg border border-gray-300 bg-gray-50 py-1.5 pl-8 pr-3 text-sm focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 outline-none">
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-between border-t border-gray-100 px-3 py-1.5 text-xs text-gray-500">
                <span id="pathInfo" class="min-w-0 truncate"></span>
                <span id="userCount" class="shrink-0 font-medium text-gray-700"></span>
            </div>

            <div id="userList" class="scroll-thin relative max-h-64 min-h-[8rem] overflow-y-auto p-1.5 lg:max-h-[calc(100vh-30rem)]"></div>
        </aside>

        {{-- ================= PANEL KANAN: AKSES ================= --}}
        <section class="min-w-0">
        @if(!$username)
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                    <i class="fas fa-user-shield text-lg"></i>
                </div>
                <h2 class="text-base font-semibold text-gray-800">Belum ada user dipilih</h2>
                <p class="mt-1 text-sm text-gray-500">Pilih group, area, unit, lalu klik nama user di daftar kiri.</p>
            </div>
        @else
            <form id="accessForm" method="POST" action="{{ route('setting.access.store') }}">
                @csrf
                <input type="hidden" name="username" value="{{ $username }}">

                {{-- KARTU USER + AKSI (menempel saat scroll) --}}
                <div class="lg:sticky lg:top-2 z-20 mb-3 flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 bg-white/95 px-4 py-3 shadow-sm backdrop-blur">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-700">{{ $selInit }}</div>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-base font-semibold text-gray-900">{{ $selName }}</h2>
                        <p class="truncate text-xs text-gray-500">
                            {{ $username }}
                            @if($sel && ($sel->group_company || $sel->office_area || $sel->unit))
                                <span class="mx-1">•</span>{{ $sel->group_company ?? '-' }} › {{ $sel->office_area ?? '-' }} › {{ $sel->unit ?? '-' }}
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="dirtyBadge" class="hidden rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">Belum disimpan</span>
                        <button type="button" id="changeUserBtn"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 lg:hidden">
                            <i class="fas fa-users text-gray-500"></i> Ganti user
                        </button>
                        <a href="{{ route('setting.access.export', ['username' => $username]) }}"
                           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                            <i class="fas fa-file-export text-gray-500"></i> Export
                        </a>
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-blue-700 transition">
                            <i class="fas fa-floppy-disk"></i> Simpan
                        </button>
                    </div>
                </div>

                {{-- BARIS ALAT: TAB + CARI + PILIH SEMUA (satu baris, hemat tinggi) --}}
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <div role="tablist" class="inline-flex rounded-lg bg-gray-200/70 p-1">
                        @foreach($sections as $i => $s)
                            <button type="button" role="tab" data-tab="{{ $s['key'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                                    class="inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-sm font-medium text-gray-600 transition hover:text-gray-900
                                           aria-selected:bg-white aria-selected:text-gray-900 aria-selected:shadow-sm">
                                <i class="fas {{ $s['icon'] }} text-xs"></i>
                                {{ $s['title'] }}
                                <span class="tab-count rounded-full bg-gray-300/60 px-1.5 text-xs font-normal">0/{{ $s['cols']->count() }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="relative min-w-[180px] flex-1">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                        <input type="text" id="findAccess" placeholder="Cari pengaturan akses..." autocomplete="off"
                               class="w-full rounded-lg border border-gray-300 bg-white py-1.5 pl-8 pr-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    </div>

                    <button type="button" id="selectAllBtn"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Pilih semua
                    </button>
                </div>

                {{-- PANEL TAB: grid padat memenuhi lebar --}}
                @foreach($sections as $i => $s)
                <div role="tabpanel" data-panel="{{ $s['key'] }}"
                     class="access-panel {{ $i === 0 ? '' : 'hidden' }} rounded-xl border border-gray-200 bg-white p-2 shadow-sm">
                    <div class="grid gap-1" style="grid-template-columns:repeat(auto-fill,minmax(230px,1fr))">
                        @forelse($s['cols'] as $field)
                            @php
                                $label   = ucwords(str_replace('_', ' ', $field));
                                $checked = !empty(data_get($s['data'], $field));
                            @endphp
                            <label class="access-row flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-transparent px-3 py-2 transition hover:bg-gray-50
                                          has-[:checked]:border-blue-200 has-[:checked]:bg-blue-50/60"
                                   data-label="{{ strtolower($label . ' ' . $field) }}" title="{{ $field }}">
                                <span class="min-w-0 break-words text-sm text-gray-800">{{ $label }}</span>
                                <input type="checkbox" class="peer sr-only access-checkbox"
                                       name="{{ $s['field'] }}[{{ $field }}]" {{ $checked ? 'checked' : '' }}>
                                <span class="relative h-5 w-10 shrink-0 rounded-full border border-gray-500 bg-transparent transition
                                             after:absolute after:left-[3px] after:top-1/2 after:h-3 after:w-3 after:-translate-y-1/2 after:rounded-full after:bg-gray-600 after:transition-all
                                             peer-checked:border-blue-600 peer-checked:bg-blue-600 peer-checked:after:left-[23px] peer-checked:after:bg-white
                                             peer-focus-visible:ring-2 peer-focus-visible:ring-blue-300"></span>
                            </label>
                        @empty
                            <p class="col-span-full px-3 py-6 text-center text-sm text-gray-400">Tidak ada kolom akses.</p>
                        @endforelse
                    </div>
                    <p class="no-match hidden px-3 py-6 text-center text-sm text-gray-400">Tidak ada pengaturan yang cocok.</p>
                </div>
                @endforeach
            </form>
        @endif
        </section>
    </div>
</div>

<script>
const users      = @json($users);
const selected   = @json($username);
const input      = document.getElementById('searchUser');
const list       = document.getElementById('userList');
const countEl    = document.getElementById('userCount');
const pathEl     = document.getElementById('pathInfo');
const filterGroup = document.getElementById('filterGroup');
const filterArea  = document.getElementById('filterArea');
const filterUnit  = document.getElementById('filterUnit');
const resetBtn    = document.getElementById('resetFilter');
const exportAllForm = document.getElementById('exportAllForm');
const LIMIT = 100;
const STORE_KEY = 'setting-access-filters';
let dirty = false;

// ---------- simpan/pulihkan filter ----------
function saveState() {
    try {
        sessionStorage.setItem(STORE_KEY, JSON.stringify({
            q: input.value, group: filterGroup.value, area: filterArea.value, unit: filterUnit.value
        }));
    } catch (e) {}
}
function loadState() {
    try { return JSON.parse(sessionStorage.getItem(STORE_KEY) || '{}'); } catch (e) { return {}; }
}

// ---------- filter berjenjang: Group -> Area -> Unit -> User ----------
function countBy(arr, key) {
    const m = new Map();
    arr.forEach(u => { const v = u[key]; if (v) m.set(v, (m.get(v) || 0) + 1); });
    return m;
}
function fillSelect(sel, items, placeholder, want) {
    const wanted = want !== undefined ? want : sel.value;
    sel.replaceChildren(new Option(placeholder, ''));
    [...items.entries()]
        .sort((a, b) => String(a[0]).localeCompare(String(b[0])))
        .forEach(([v, c]) => sel.add(new Option(v + ' (' + c + ')', v)));
    sel.value = items.has(wanted) ? wanted : '';
    sel.disabled = items.size === 0;
}
function refreshFilters(want) {
    want = want || {};
    fillSelect(filterGroup, countBy(users, 'group_company'),
        'Semua group (' + users.length + ' user)', want.group);

    const inGroup = users.filter(u => !filterGroup.value || u.group_company === filterGroup.value);
    fillSelect(filterArea, countBy(inGroup, 'office_area'),
        filterGroup.value ? 'Semua area di group ini' : 'Semua area', want.area);

    const inArea = inGroup.filter(u => !filterArea.value || u.office_area === filterArea.value);
    fillSelect(filterUnit, countBy(inArea, 'unit'),
        filterArea.value ? 'Semua unit di area ini' : 'Semua unit', want.unit);
}

function getFilteredUsers() {
    const q = input.value.toLowerCase().trim();
    const group = filterGroup.value, area = filterArea.value, unit = filterUnit.value;
    return users.filter(u => {
        const text = ((u.nama_pelanggan || '') + ' ' + (u.username_pelanggan || '')).toLowerCase();
        return (!q || text.includes(q))
            && (!group || u.group_company === group)
            && (!area  || u.office_area === area)
            && (!unit  || u.unit === unit);
    });
}

function initials(name) {
    return (name || '?').trim().split(/\s+/).slice(0, 2).map(s => s[0]).join('').toUpperCase();
}

function renderList() {
    const filtered = getFilteredUsers();
    countEl.textContent = filtered.length + ' user';
    pathEl.textContent = [filterGroup.value, filterArea.value, filterUnit.value].filter(Boolean).join(' › ') || 'Semua user';
    list.replaceChildren();

    if (!filtered.length) {
        const empty = document.createElement('div');
        empty.className = 'px-3 py-8 text-center text-sm text-gray-400';
        empty.textContent = 'Tidak ada user yang cocok.';
        list.appendChild(empty);
        return;
    }

    filtered.slice(0, LIMIT).forEach(u => {
        const isActive = String(u.username_pelanggan) === String(selected);
        const a = document.createElement('a');
        a.href = '?username=' + encodeURIComponent(u.username_pelanggan);
        a.className = 'relative flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 transition hover:bg-gray-100 '
            + (isActive ? 'bg-blue-50 before:absolute before:left-0 before:top-2 before:bottom-2 before:w-[3px] before:rounded-full before:bg-blue-600' : '');
        if (isActive) a.setAttribute('aria-current', 'true');

        const av = document.createElement('span');
        av.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold '
            + (isActive ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600');
        av.textContent = initials(u.nama_pelanggan);

        const box = document.createElement('span');
        box.className = 'min-w-0 flex-1';
        const name = document.createElement('span');
        name.className = 'block truncate text-sm font-medium text-gray-900';
        name.textContent = u.nama_pelanggan;
        const meta = document.createElement('span');
        meta.className = 'block truncate text-xs text-gray-500';
        meta.textContent = u.username_pelanggan + (u.unit ? ' • ' + u.unit : '');
        box.append(name, meta);

        a.append(av, box);
        a.addEventListener('click', e => {
            if (dirty && !confirm('Perubahan belum disimpan. Tetap pindah user?')) e.preventDefault();
        });
        list.appendChild(a);
    });

    if (filtered.length > LIMIT) {
        const more = document.createElement('div');
        more.className = 'px-3 py-2 text-center text-xs italic text-gray-400';
        more.textContent = 'dan ' + (filtered.length - LIMIT) + ' lainnya — persempit dengan filter/pencarian';
        list.appendChild(more);
    }
}

function onFilterChange() { refreshFilters(); saveState(); renderList(); }

filterGroup.addEventListener('change', onFilterChange);
filterArea.addEventListener('change', onFilterChange);
filterUnit.addEventListener('change', onFilterChange);
input.addEventListener('input', () => { saveState(); renderList(); });
resetBtn.addEventListener('click', () => {
    input.value = '';
    refreshFilters({ group: '', area: '', unit: '' });
    saveState(); renderList(); input.focus();
});

(function init() {
    const s = loadState();
    input.value = s.q || '';
    refreshFilters({ group: s.group || '', area: s.area || '', unit: s.unit || '' });
    renderList();
    const activeItem = list.querySelector('[aria-current]');
    if (activeItem) list.scrollTop = Math.max(0, activeItem.offsetTop - 60);
})();

// ---------- export semua user terfilter (POST) ----------
document.getElementById('exportAllBtn').addEventListener('click', function (e) {
    e.preventDefault();
    const filtered = getFilteredUsers();
    if (!filtered.length) { alert('Tidak ada user yang sesuai filter.'); return; }
    document.getElementById('exportUsernames').value = JSON.stringify(filtered.map(u => u.username_pelanggan));
    document.getElementById('exportGroup').value  = filterGroup.value;
    document.getElementById('exportArea').value   = filterArea.value;
    document.getElementById('exportUnit').value   = filterUnit.value;
    document.getElementById('exportSearch').value = input.value.trim();
    exportAllForm.submit();
});

// ---------- panel kanan ----------
const form = document.getElementById('accessForm');
if (form) {
    const tabs   = [...form.querySelectorAll('[data-tab]')];
    const panels = [...form.querySelectorAll('[data-panel]')];
    const selectAllBtn = document.getElementById('selectAllBtn');
    let activeTab = tabs[0].dataset.tab;

    const panelOf = k => panels.find(p => p.dataset.panel === k);
    const rowsOf  = p => [...p.querySelectorAll('.access-row')];
    const visibleRows = p => rowsOf(p).filter(r => !r.classList.contains('hidden'));

    function updateCounts() {
        tabs.forEach(t => {
            const rows = rowsOf(panelOf(t.dataset.tab));
            const on = rows.filter(r => r.querySelector('.access-checkbox').checked).length;
            t.querySelector('.tab-count').textContent = on + '/' + rows.length;
        });
        const rows = visibleRows(panelOf(activeTab));
        const allOn = rows.length > 0 && rows.every(r => r.querySelector('.access-checkbox').checked);
        selectAllBtn.textContent = allOn ? 'Hapus semua' : 'Pilih semua';
        selectAllBtn.disabled = rows.length === 0;
        selectAllBtn.classList.toggle('opacity-50', rows.length === 0);
    }
    function showTab(k) {
        activeTab = k;
        tabs.forEach(t => t.setAttribute('aria-selected', t.dataset.tab === k ? 'true' : 'false'));
        panels.forEach(p => p.classList.toggle('hidden', p.dataset.panel !== k));
        updateCounts();
    }
    function setDirty() {
        dirty = true;
        document.getElementById('dirtyBadge').classList.remove('hidden');
    }

    tabs.forEach(t => t.addEventListener('click', () => showTab(t.dataset.tab)));
    form.addEventListener('change', e => {
        if (e.target.classList.contains('access-checkbox')) { setDirty(); updateCounts(); }
    });
    selectAllBtn.addEventListener('click', () => {
        const rows = visibleRows(panelOf(activeTab));
        const allOn = rows.every(r => r.querySelector('.access-checkbox').checked);
        rows.forEach(r => { r.querySelector('.access-checkbox').checked = !allOn; });
        setDirty(); updateCounts();
    });

    // cari pengaturan akses (di semua tab; pindah tab otomatis bila tab aktif kosong)
    document.getElementById('findAccess').addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        const shown = {};
        panels.forEach(p => {
            let n = 0;
            rowsOf(p).forEach(r => {
                const match = !q || r.dataset.label.includes(q);
                r.classList.toggle('hidden', !match);
                if (match) n++;
            });
            shown[p.dataset.panel] = n;
            p.querySelector('.no-match').classList.toggle('hidden', n > 0 || rowsOf(p).length === 0);
        });
        if (q && shown[activeTab] === 0) {
            const other = Object.keys(shown).find(k => shown[k] > 0);
            if (other) { showTab(other); return; }
        }
        updateCounts();
    });
    form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.id === 'findAccess') e.preventDefault(); });

    document.getElementById('changeUserBtn')?.addEventListener('click', () => {
        document.getElementById('pickerPane').classList.toggle('hidden');
    });

    form.addEventListener('submit', () => { dirty = false; });
    updateCounts();
}
</script>
@endsection
