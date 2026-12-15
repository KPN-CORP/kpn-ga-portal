@extends('layouts.app-sidebar')
@section('title', 'Setting Access')

@push('styles')
<style>
    /* Lebar penuh: kurangi padding bawaan <main> khusus halaman ini */
    main { padding-left: .75rem !important; padding-right: .75rem !important; }
    .scroll-thin { scrollbar-width: thin; }
    .bulk-row[data-state="1"] { background:#eff6ff; border-color:#bfdbfe; }
    .bulk-row[data-state="0"] { background:#fef2f2; border-color:#fecaca; }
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
            {{-- SWITCH MODE: per user / massal --}}
            <div role="tablist" id="modeSwitch" class="mb-3 inline-flex rounded-lg bg-gray-200/70 p-1">
                <button type="button" role="tab" data-mode="single" aria-selected="true"
                        class="inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-sm font-medium text-gray-600 transition hover:text-gray-900
                               aria-selected:bg-white aria-selected:text-gray-900 aria-selected:shadow-sm">
                    <i class="fas fa-user text-xs"></i> Per user
                </button>
                <button type="button" role="tab" data-mode="bulk" aria-selected="false"
                        class="inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-sm font-medium text-gray-600 transition hover:text-gray-900
                               aria-selected:bg-white aria-selected:text-gray-900 aria-selected:shadow-sm">
                    <i class="fas fa-users text-xs"></i> Massal
                    <span id="modeBulkBadge" class="rounded-full bg-gray-300/60 px-1.5 text-xs font-normal">0</span>
                </button>
            </div>

        <div id="singleMode">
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
        </div>{{-- /singleMode --}}

        {{-- ================= MODE MASSAL: terapkan ke semua user terfilter ================= --}}
        <div id="bulkMode" class="hidden">
            <form id="bulkForm" method="POST" action="{{ route('setting.access.bulk') }}">
                @csrf
                <input type="hidden" name="usernames" id="bulkUsernames">

                <div class="lg:sticky lg:top-2 z-20 mb-3 flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50/95 px-4 py-3 shadow-sm backdrop-blur">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                        <i class="fas fa-users-gear"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-semibold text-gray-900">Terapkan ke <span id="bulkCount">0</span> user</h2>
                        <p id="bulkPath" class="truncate text-xs text-gray-600"></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="bulkSummary" class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-gray-600 ring-1 ring-gray-200">Belum ada perubahan</span>
                        <button type="button" id="bulkOpenMenu"
                                class="inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-sm font-medium text-amber-800 hover:bg-amber-100 transition"
                                title="Set semua akses Menu = Aktif">
                            <i class="fas fa-lock-open text-xs"></i> Buka semua menu
                        </button>
                        <button type="submit" id="bulkSubmit"
                                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50 transition">
                            <i class="fas fa-paper-plane"></i> Terapkan
                        </button>
                    </div>
                </div>

                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <div role="tablist" class="inline-flex rounded-lg bg-gray-200/70 p-1">
                        @foreach($sections as $i => $s)
                            <button type="button" role="tab" data-btab="{{ $s['key'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                                    class="inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-sm font-medium text-gray-600 transition hover:text-gray-900
                                           aria-selected:bg-white aria-selected:text-gray-900 aria-selected:shadow-sm">
                                <i class="fas {{ $s['icon'] }} text-xs"></i>
                                {{ $s['title'] }}
                                <span class="btab-count rounded-full bg-gray-300/60 px-1.5 text-xs font-normal">0 diubah</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="relative min-w-[180px] flex-1">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                        <input type="text" id="bulkFind" placeholder="Cari pengaturan akses..." autocomplete="off"
                               class="w-full rounded-lg border border-gray-300 bg-white py-1.5 pl-8 pr-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    </div>

                    <div class="inline-flex overflow-hidden rounded-lg border border-gray-300 bg-white text-sm font-medium">
                        <button type="button" data-bulk-all="1" class="px-3 py-1.5 text-blue-700 hover:bg-blue-50 transition">Aktifkan semua</button>
                        <button type="button" data-bulk-all="0" class="border-l border-gray-300 px-3 py-1.5 text-red-600 hover:bg-red-50 transition">Matikan semua</button>
                        <button type="button" data-bulk-all="keep" class="border-l border-gray-300 px-3 py-1.5 text-gray-600 hover:bg-gray-50 transition">Reset</button>
                    </div>
                </div>

                <p class="mb-2 text-xs text-gray-500">
                    Tiap akses: <b>Biarkan</b> = tidak diubah, <b>Aktif</b> = diberikan ke semua user terfilter, <b>Mati</b> = dicabut dari semua user terfilter.
                </p>

                @foreach($sections as $i => $s)
                <div role="tabpanel" data-bpanel="{{ $s['key'] }}"
                     class="bulk-panel {{ $i === 0 ? '' : 'hidden' }} rounded-xl border border-gray-200 bg-white p-2 shadow-sm">
                    <div class="grid gap-1" style="grid-template-columns:repeat(auto-fill,minmax(290px,1fr))">
                        @forelse($s['cols'] as $field)
                            @php $label = ucwords(str_replace('_', ' ', $field)); @endphp
                            <div class="bulk-row flex items-center justify-between gap-3 rounded-lg border border-transparent px-3 py-1.5 transition hover:bg-gray-50"
                                 data-state="keep" data-label="{{ strtolower($label . ' ' . $field) }}" title="{{ $field }}">
                                <span class="min-w-0 break-words text-sm text-gray-800">{{ $label }}</span>
                                <div class="inline-flex shrink-0 rounded-md bg-gray-100 p-0.5 text-[11px] font-medium" role="radiogroup" aria-label="{{ $label }}">
                                    <label class="cursor-pointer">
                                        <input type="radio" class="peer sr-only bulk-radio" name="{{ $s['field'] }}[{{ $field }}]" value="keep" checked>
                                        <span class="block rounded px-2 py-1 text-gray-500 peer-checked:bg-white peer-checked:text-gray-800 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-blue-300">Biarkan</span>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" class="peer sr-only bulk-radio" name="{{ $s['field'] }}[{{ $field }}]" value="1">
                                        <span class="block rounded px-2 py-1 text-gray-500 peer-checked:bg-blue-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-blue-300">Aktif</span>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" class="peer sr-only bulk-radio" name="{{ $s['field'] }}[{{ $field }}]" value="0">
                                        <span class="block rounded px-2 py-1 text-gray-500 peer-checked:bg-red-500 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-red-300">Mati</span>
                                    </label>
                                </div>
                            </div>
                        @empty
                            <p class="col-span-full px-3 py-6 text-center text-sm text-gray-400">Tidak ada kolom akses.</p>
                        @endforelse
                    </div>
                    <p class="no-match hidden px-3 py-6 text-center text-sm text-gray-400">Tidak ada pengaturan yang cocok.</p>
                </div>
                @endforeach
            </form>
        </div>{{-- /bulkMode --}}
        </section>
    </div>
</div>

{{-- MODAL KONFIRMASI MASSAL --}}
<div id="bModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="bModalTitle">
    <div id="bBackdrop" class="absolute inset-0 bg-gray-900/50"></div>
    <div class="relative w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
        <h3 id="bModalTitle" class="text-base font-semibold text-gray-900">Terapkan akses massal?</h3>
        <dl class="mt-3 space-y-1.5 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-gray-500">Target</dt><dd id="bmTarget" class="text-right font-semibold text-gray-900"></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-gray-500">Filter</dt><dd id="bmPath" class="text-right text-gray-700"></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-gray-500">Dashboard</dt><dd id="bmDash" class="text-right text-gray-700"></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-gray-500">Menu</dt><dd id="bmMenu" class="text-right text-gray-700"></dd></div>
        </dl>
        <p id="bmWarn" class="mt-3 hidden rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700"></p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" id="bmCancel" class="rounded-lg px-4 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100 transition">Batal</button>
            <button type="button" id="bmConfirm" class="rounded-lg bg-blue-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-blue-700 transition">Ya, terapkan</button>
        </div>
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
let onListRendered = null;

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
    if (onListRendered) onListRendered(filtered.length);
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

// ================= MODE MASSAL =================
(function () {
    const MODE_KEY = 'setting-access-mode';
    const modeBtns = [...document.querySelectorAll('#modeSwitch [data-mode]')];
    const singleEl = document.getElementById('singleMode');
    const bulkEl   = document.getElementById('bulkMode');
    const picker   = document.getElementById('pickerPane');
    const bform    = document.getElementById('bulkForm');
    const btabs    = [...bform.querySelectorAll('[data-btab]')];
    const bpanels  = [...bform.querySelectorAll('[data-bpanel]')];
    const submitBtn = document.getElementById('bulkSubmit');
    const modal    = document.getElementById('bModal');
    let activeTab  = btabs[0] ? btabs[0].dataset.btab : null;
    let mode = 'single';
    try { mode = sessionStorage.getItem(MODE_KEY) === 'bulk' ? 'bulk' : 'single'; } catch (e) {}

    const storeMode = m => { try { sessionStorage.setItem(MODE_KEY, m); } catch (e) {} };
    const panelOf = k => bpanels.find(p => p.dataset.bpanel === k);
    const rowsOf  = p => [...p.querySelectorAll('.bulk-row')];
    const visibleRows = p => rowsOf(p).filter(r => !r.classList.contains('hidden'));
    const valueOf = r => r.querySelector('.bulk-radio:checked').value;
    const pathText = () => [filterGroup.value, filterArea.value, filterUnit.value].filter(Boolean).join(' › ')
        + (input.value.trim() ? ((filterGroup.value || filterArea.value || filterUnit.value) ? ' ' : '') + '“' + input.value.trim() + '”' : '');

    function counts(key) {
        const rows = rowsOf(panelOf(key));
        return { on: rows.filter(r => valueOf(r) === '1').length, off: rows.filter(r => valueOf(r) === '0').length };
    }

    function refresh() {
        let totOn = 0, totOff = 0;
        btabs.forEach(t => {
            const c = counts(t.dataset.btab);
            totOn += c.on; totOff += c.off;
            t.querySelector('.btab-count').textContent = (c.on + c.off) ? (c.on + ' aktif · ' + c.off + ' mati') : '0 diubah';
        });
        const sum = document.getElementById('bulkSummary');
        sum.textContent = (totOn + totOff) ? (totOn + ' diaktifkan · ' + totOff + ' dimatikan') : 'Belum ada perubahan';
        sum.className = 'rounded-full px-2.5 py-1 text-xs font-medium ring-1 ' +
            ((totOn + totOff) ? 'bg-blue-50 text-blue-700 ring-blue-200' : 'bg-white text-gray-600 ring-gray-200');
        submitBtn.disabled = (totOn + totOff) === 0 || currentCount() === 0;
    }

    const currentCount = () => getFilteredUsers().length;

    function refreshInfo() {
        const n = currentCount();
        document.getElementById('bulkCount').textContent = n;
        document.getElementById('modeBulkBadge').textContent = n;
        const p = pathText();
        document.getElementById('bulkPath').textContent = p ? 'Filter: ' + p : 'Tanpa filter — berlaku untuk SEMUA user';
        submitBtn.disabled = submitBtn.disabled || n === 0;
        refresh();
    }
    onListRendered = refreshInfo;

    function applyMode(m) {
        mode = m; storeMode(m);
        modeBtns.forEach(b => b.setAttribute('aria-selected', b.dataset.mode === m ? 'true' : 'false'));
        singleEl.classList.toggle('hidden', m === 'bulk');
        bulkEl.classList.toggle('hidden', m !== 'bulk');
        // panel kiri harus terlihat di mode massal (di mobile disembunyikan saat user dipilih)
        picker.classList.toggle('hidden', m === 'single' && !!selected);
        if (m === 'bulk') refreshInfo();
    }

    modeBtns.forEach(b => b.addEventListener('click', () => {
        if (b.dataset.mode === mode) return;
        if (mode === 'single' && typeof dirty !== 'undefined' && dirty && !confirm('Perubahan belum disimpan. Tetap pindah ke mode massal?')) return;
        applyMode(b.dataset.mode);
    }));

    // klik user di daftar = kembali ke mode per user
    list.addEventListener('click', e => {
        if (e.target.closest('a') && !e.defaultPrevented) storeMode('single');
    });

    // tab, cari, set semua
    function showTab(k) {
        activeTab = k;
        btabs.forEach(t => t.setAttribute('aria-selected', t.dataset.btab === k ? 'true' : 'false'));
        bpanels.forEach(p => p.classList.toggle('hidden', p.dataset.bpanel !== k));
    }
    btabs.forEach(t => t.addEventListener('click', () => showTab(t.dataset.btab)));

    function setRow(r, v) {
        const radio = r.querySelector('.bulk-radio[value="' + v + '"]');
        radio.checked = true; r.dataset.state = v;
    }
    bform.addEventListener('change', e => {
        if (e.target.classList.contains('bulk-radio')) {
            e.target.closest('.bulk-row').dataset.state = e.target.value;
            refresh();
        }
    });
    bform.querySelectorAll('[data-bulk-all]').forEach(btn => btn.addEventListener('click', () => {
        visibleRows(panelOf(activeTab)).forEach(r => setRow(r, btn.dataset.bulkAll));
        refresh();
    }));
    document.getElementById('bulkOpenMenu').addEventListener('click', () => {
        rowsOf(panelOf('menu')).forEach(r => setRow(r, '1'));
        showTab('menu'); refresh();
    });

    document.getElementById('bulkFind').addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        const shown = {};
        bpanels.forEach(p => {
            let n = 0;
            rowsOf(p).forEach(r => {
                const ok = !q || r.dataset.label.includes(q);
                r.classList.toggle('hidden', !ok);
                if (ok) n++;
            });
            shown[p.dataset.bpanel] = n;
            p.querySelector('.no-match').classList.toggle('hidden', n > 0 || rowsOf(p).length === 0);
        });
        if (q && shown[activeTab] === 0) {
            const other = Object.keys(shown).find(k => shown[k] > 0);
            if (other) showTab(other);
        }
    });
    bform.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.id === 'bulkFind') e.preventDefault(); });

    // konfirmasi + submit
    const closeModal = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };
    bform.addEventListener('submit', e => {
        e.preventDefault();
        const n = currentCount();
        if (!n) { alert('Tidak ada user yang sesuai filter.'); return; }
        const d = counts('dash'), m = counts('menu');
        if (!(d.on + d.off + m.on + m.off)) { alert('Belum ada akses yang diubah.'); return; }

        const fmt = c => (c.on + c.off) ? (c.on + ' diaktifkan, ' + c.off + ' dimatikan') : 'tidak diubah';
        document.getElementById('bmTarget').textContent = n + ' user';
        document.getElementById('bmPath').textContent = pathText() || 'Tanpa filter (semua user)';
        document.getElementById('bmDash').textContent = fmt(d);
        document.getElementById('bmMenu').textContent = fmt(m);

        const warn = [];
        if (!pathText()) warn.push('Tidak ada filter: perubahan berlaku untuk SEMUA user.');
        if (d.off + m.off) warn.push('Akses berstatus "Mati" akan dicabut dari semua user target.');
        const w = document.getElementById('bmWarn');
        w.textContent = warn.join(' ');
        w.classList.toggle('hidden', !warn.length);

        modal.classList.remove('hidden'); modal.classList.add('flex');
        document.getElementById('bmConfirm').focus();
    });
    document.getElementById('bmConfirm').addEventListener('click', function () {
        document.getElementById('bulkUsernames').value = JSON.stringify(getFilteredUsers().map(u => u.username_pelanggan));
        this.disabled = true; this.textContent = 'Memproses…';
        bform.submit();
    });
    document.getElementById('bmCancel').addEventListener('click', closeModal);
    document.getElementById('bBackdrop').addEventListener('click', closeModal);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

    applyMode(mode);
    refreshInfo();
})();
</script>
@endsection
