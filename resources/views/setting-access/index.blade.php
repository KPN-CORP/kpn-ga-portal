@extends('layouts.app-sidebar')
@section('title', 'Setting Access')

@push('styles')
<style>
    /* Halaman ini memakai CSS sendiri (prefix .sa-) supaya tidak bergantung pada build Tailwind. */
    main { padding: .5rem .75rem !important; }

    .sa-page { display:flex; flex-direction:column; gap:.5rem; font-size:13px; color:#1e293b; line-height:1.35; }
    .sa-page [hidden] { display:none !important; }
    .sa-page *, .sa-page *::before, .sa-page *::after { box-sizing:border-box; }
    @@media (min-width:720px) { .sa-page { height:calc(100vh - 1.25rem); } }
    @@media (max-width:1023px) { .sa-head { padding-left:3.25rem; } }

    /* ---------- header ---------- */
    .sa-page .sa-head { display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; min-height:2.5rem; }
    .sa-page .sa-head h1 { font-size:16px; font-weight:700; color:#0f172a; margin:0; }
    .sa-page .sa-head p { font-size:11.5px; color:#64748b; margin:0; }
    .sa-page .sa-flash { display:flex; align-items:center; gap:.4rem; border-radius:8px; padding:.3rem .6rem; font-size:12px; border:1px solid; transition:opacity .4s; }
    .sa-page .sa-flash.ok  { background:#ecfdf5; border-color:#a7f3d0; color:#065f46; }
    .sa-page .sa-flash.err { background:#fef2f2; border-color:#fecaca; color:#991b1b; }

    /* ---------- grid 2 kolom ---------- */
    .sa-page .sa-main { display:grid; grid-template-columns:1fr; gap:.6rem; flex:1; min-height:0; }
    @@media (min-width:720px) { .sa-page .sa-main { grid-template-columns:minmax(240px,290px) minmax(0,1fr); } }

    .sa-page .sa-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 1px 2px rgba(15,23,42,.04); display:flex; flex-direction:column; min-height:0; min-width:0; overflow:hidden; }

    /* ---------- kontrol dasar ---------- */
    .sa-page .sa-input { width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:5px 9px; font-size:12.5px; background:#fff; color:#0f172a; outline:none; height:30px; }
    .sa-page .sa-input:focus { border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.15); }
    .sa-page .sa-input:disabled { background:#f1f5f9; color:#94a3b8; }
    .sa-page .sa-search { position:relative; flex:1; min-width:140px; }
    .sa-page .sa-search i { position:absolute; left:9px; top:50%; transform:translateY(-50%); font-size:11px; color:#94a3b8; pointer-events:none; }
    .sa-page .sa-search .sa-input { padding-left:27px; }

    .sa-page .sa-btn { display:inline-flex; align-items:center; gap:.4rem; height:30px; padding:0 .75rem; border-radius:8px; font-size:12.5px; font-weight:600;
        border:1px solid #cbd5e1; background:#fff; color:#334155; cursor:pointer; white-space:nowrap; text-decoration:none; transition:background-color .15s,border-color .15s; }
    .sa-page .sa-btn:hover { background:#f1f5f9; }
    .sa-page .sa-btn:disabled { opacity:.5; cursor:not-allowed; }
    .sa-page .sa-btn.primary { background:#2563eb; border-color:#2563eb; color:#fff; }
    .sa-page .sa-btn.primary:hover { background:#1d4ed8; }
    .sa-page .sa-btn.warn { background:#fffbeb; border-color:#fcd34d; color:#92400e; }
    .sa-page .sa-btn.warn:hover { background:#fef3c7; }
    .sa-page .sa-btn.sm { height:26px; padding:0 .55rem; font-size:12px; }
    .sa-page .sa-btn:focus-visible, .sa-page .sa-user:focus-visible { outline:2px solid #3b82f6; outline-offset:1px; }
    .sa-page .sa-link { background:none; border:0; padding:0; color:#2563eb; font-size:12px; cursor:pointer; }
    .sa-page .sa-link:hover { text-decoration:underline; }

    .sa-page .sa-seg { display:inline-flex; gap:2px; padding:3px; background:#e2e8f0; border-radius:9px; flex:none; }
    .sa-page .sa-seg button { display:inline-flex; align-items:center; gap:.35rem; padding:4px 11px; border-radius:7px; border:0; background:transparent;
        color:#475569; font-size:12.5px; font-weight:600; cursor:pointer; transition:background-color .15s,color .15s; }
    .sa-page .sa-seg button:hover { color:#0f172a; }
    .sa-page .sa-seg button[aria-selected="true"] { background:#fff; color:#0f172a; box-shadow:0 1px 2px rgba(15,23,42,.12); }
    .sa-page .sa-seg i { font-size:11px; }
    .sa-page .sa-badge { font-size:11px; font-weight:600; background:rgba(100,116,139,.18); border-radius:99px; padding:0 6px; }

    /* ---------- panel kiri ---------- */
    .sa-page .sa-left-top { padding:.6rem .65rem .4rem; display:flex; flex-direction:column; gap:.4rem; border-bottom:1px solid #f1f5f9; }
    .sa-page .sa-left-title { display:flex; align-items:center; justify-content:space-between; }
    .sa-page .sa-left-title h2 { font-size:13px; font-weight:700; margin:0; color:#0f172a; }
    .sa-page .sa-field label { display:flex; align-items:center; gap:.35rem; font-size:10.5px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:.03em; margin-bottom:2px; }
    .sa-page .sa-field label b { display:inline-flex; width:14px; height:14px; align-items:center; justify-content:center; border-radius:50%; background:#2563eb; color:#fff; font-size:9px; }
    .sa-page .sa-meta { display:flex; justify-content:space-between; gap:.5rem; padding:.3rem .75rem; font-size:11.5px; color:#64748b; background:#f8fafc; border-bottom:1px solid #f1f5f9; }
    .sa-page .sa-meta span:first-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sa-page .sa-meta b { color:#0f172a; font-weight:600; flex:none; }
    .sa-page .sa-users { flex:1; min-height:0; overflow-y:auto; padding:.3rem; scrollbar-width:thin; }
    @@media (max-width:719px) { .sa-page .sa-users { max-height:15rem; } }
    .sa-page .sa-user { position:relative; display:flex; align-items:center; gap:.55rem; padding:.35rem .5rem; border-radius:8px; text-decoration:none; color:inherit; }
    .sa-page .sa-user:hover { background:#f1f5f9; }
    .sa-page .sa-user.active { background:#eff6ff; }
    .sa-page .sa-user.active::before { content:""; position:absolute; left:0; top:7px; bottom:7px; width:3px; border-radius:3px; background:#2563eb; }
    .sa-page .sa-av { flex:none; width:28px; height:28px; border-radius:50%; background:#f1f5f9; color:#475569; font-size:10.5px; font-weight:700; display:flex; align-items:center; justify-content:center; }
    .sa-page .sa-user.active .sa-av { background:#2563eb; color:#fff; }
    .sa-page .sa-user-t { min-width:0; flex:1; }
    .sa-page .sa-user-t strong { display:block; font-size:12.5px; font-weight:600; color:#0f172a; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sa-page .sa-user-t small { display:block; font-size:11px; color:#64748b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sa-page .sa-empty { padding:2rem .75rem; text-align:center; font-size:12px; color:#94a3b8; }
    .sa-page .sa-left-foot { padding:.45rem .55rem; border-top:1px solid #f1f5f9; }
    .sa-page .sa-left-foot .sa-btn { width:100%; justify-content:center; }

    /* ---------- panel kanan ---------- */
    .sa-page .sa-bar { display:flex; align-items:center; flex-wrap:wrap; gap:.5rem; padding:.5rem .65rem; border-bottom:1px solid #f1f5f9; }
    .sa-page .sa-ctx { display:flex; align-items:center; flex:1; gap:.5rem; min-width:0; flex-wrap:wrap; justify-content:flex-end; }
    .sa-page .sa-who { display:flex; align-items:center; gap:.5rem; flex:1; min-width:120px; }
    .sa-page .sa-who .sa-av { width:30px; height:30px; background:#dbeafe; color:#1d4ed8; }
    .sa-page .sa-who div { min-width:0; }
    .sa-page .sa-who strong { display:block; font-size:13px; font-weight:700; color:#0f172a; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sa-page .sa-who small { display:block; font-size:11px; color:#64748b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sa-page .sa-pill { font-size:11.5px; font-weight:600; border-radius:99px; padding:2px 9px; background:#f1f5f9; color:#475569; white-space:nowrap; }
    .sa-page .sa-pill.dirty { background:#fef3c7; color:#92400e; }
    .sa-page .sa-pill.info  { background:#dbeafe; color:#1d4ed8; }

    .sa-page .sa-mode { display:flex; flex-direction:column; flex:1; min-height:0; }
    .sa-page .sa-mode > form { display:flex; flex-direction:column; flex:1; min-height:0; }
    .sa-page .sa-tools { display:flex; align-items:center; flex-wrap:wrap; gap:.45rem; padding:.5rem .65rem; }
    .sa-page .sa-hint { padding:0 .75rem .35rem; font-size:11.5px; color:#64748b; }
    .sa-page .sa-body { flex:1; min-height:0; overflow-y:auto; padding:.2rem .5rem .6rem; scrollbar-width:thin; }
    .sa-page .sa-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:2px 8px; }
    .sa-page .sa-grid.wide { grid-template-columns:repeat(auto-fill,minmax(255px,1fr)); }
    .sa-page .sa-nomatch { padding:2rem; text-align:center; color:#94a3b8; font-size:12px; }

    /* baris akses (per user): switch */
    .sa-page .sa-row { position:relative; display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.3rem .55rem; min-height:32px;
        border:1px solid transparent; border-radius:8px; cursor:pointer; user-select:none; }
    .sa-page .sa-row:hover { background:#f8fafc; }
    .sa-page .sa-row[data-on="1"] { background:#eff6ff; border-color:#dbeafe; }
    .sa-page .sa-row-t { min-width:0; font-size:12.5px; overflow-wrap:anywhere; }
    .sa-page .sa-cb { position:absolute; opacity:0; pointer-events:none; }
    .sa-page .sa-sw { position:relative; flex:none; width:34px; height:18px; border-radius:99px; background:#cbd5e1; transition:background-color .15s; }
    .sa-page .sa-sw::after { content:""; position:absolute; top:2px; left:2px; width:14px; height:14px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,.25); transition:left .15s; }
    .sa-page .sa-cb:checked ~ .sa-sw { background:#2563eb; }
    .sa-page .sa-cb:checked ~ .sa-sw::after { left:18px; }
    .sa-page .sa-cb:focus-visible ~ .sa-sw { outline:2px solid #93c5fd; outline-offset:2px; }

    /* baris akses (massal): Biarkan / Aktif / Mati */
    .sa-page .sa-brow { display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.25rem .55rem; min-height:32px; border:1px solid transparent; border-radius:8px; }
    .sa-page .sa-brow:hover { background:#f8fafc; }
    .sa-page .sa-brow[data-state="1"] { background:#eff6ff; border-color:#bfdbfe; }
    .sa-page .sa-brow[data-state="0"] { background:#fef2f2; border-color:#fecaca; }
    .sa-page .sa-tri { display:inline-flex; flex:none; padding:2px; background:#e2e8f0; border-radius:7px; }
    .sa-page .sa-tri label { position:relative; cursor:pointer; }
    .sa-page .sa-tri input { position:absolute; opacity:0; pointer-events:none; }
    .sa-page .sa-tri span { display:block; padding:2px 8px; border-radius:5px; font-size:11px; font-weight:600; color:#64748b; }
    .sa-page .sa-tri input:checked + .k   { background:#fff; color:#0f172a; box-shadow:0 1px 2px rgba(15,23,42,.15); }
    .sa-page .sa-tri input:checked + .on  { background:#2563eb; color:#fff; }
    .sa-page .sa-tri input:checked + .off { background:#ef4444; color:#fff; }
    .sa-page .sa-tri input:focus-visible + span { outline:2px solid #3b82f6; outline-offset:1px; }

    .sa-page .sa-foot { display:flex; align-items:center; gap:.5rem; padding:.5rem .65rem; border-top:1px solid #f1f5f9; background:#f8fafc; }

    /* ---------- empty state ---------- */
    .sa-page .sa-blank { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.4rem; padding:2rem; text-align:center; color:#64748b; }
    .sa-page .sa-blank .ic { width:44px; height:44px; border-radius:50%; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size:17px; }
    .sa-page .sa-blank h3 { font-size:14px; font-weight:700; color:#0f172a; margin:0; }
    .sa-page .sa-blank p { font-size:12px; margin:0; max-width:300px; }

    /* ---------- modal ---------- */
    .sa-page .sa-modal { position:fixed; inset:0; z-index:80; display:flex; align-items:center; justify-content:center; padding:1rem; }
    .sa-page .sa-modal-bg { position:absolute; inset:0; background:rgba(15,23,42,.5); }
    .sa-page .sa-dialog { position:relative; width:100%; max-width:26rem; background:#fff; border-radius:12px; padding:1.1rem; box-shadow:0 20px 40px rgba(15,23,42,.25); }
    .sa-page .sa-dialog h3 { margin:0 0 .6rem; font-size:15px; font-weight:700; color:#0f172a; }
    .sa-page .sa-dialog dl { margin:0; display:grid; gap:.35rem; font-size:13px; }
    .sa-page .sa-dialog dl div { display:flex; justify-content:space-between; gap:1rem; }
    .sa-page .sa-dialog dt { color:#64748b; }
    .sa-page .sa-dialog dd { margin:0; text-align:right; color:#0f172a; }
    .sa-page .sa-warnbox { margin-top:.7rem; padding:.5rem .65rem; border-radius:8px; background:#fef2f2; color:#b91c1c; font-size:12px; }
    .sa-page .sa-dialog-act { display:flex; justify-content:flex-end; gap:.5rem; margin-top:1rem; }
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

<div class="sa-page">

    {{-- ================= HEADER ================= --}}
    <div class="sa-head">
        <div>
            <h1>Setting Akses User</h1>
            <p>Pilih Group → Area → Unit → User di kiri, atur akses di kanan. Pakai tab <b>Massal</b> untuk banyak user sekaligus.</p>
        </div>
        <div>
            @if(session('success'))
                <div class="sa-flash ok" data-flash><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="sa-flash err" data-flash><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="sa-flash err" data-flash><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
            @endif
        </div>
    </div>

    <div class="sa-main">

        {{-- ================= KIRI: FILTER + DAFTAR USER ================= --}}
        <aside class="sa-card" id="pickerPane">
            <div class="sa-left-top">
                <div class="sa-left-title">
                    <h2>Pilih user</h2>
                    <button id="resetFilter" type="button" class="sa-link">Reset</button>
                </div>
                <div class="sa-field">
                    <label><b>1</b> Group Company</label>
                    <select id="filterGroup" class="sa-input"></select>
                </div>
                <div class="sa-field">
                    <label><b>2</b> Office Area</label>
                    <select id="filterArea" class="sa-input"></select>
                </div>
                <div class="sa-field">
                    <label><b>3</b> Unit</label>
                    <select id="filterUnit" class="sa-input"></select>
                </div>
                <div class="sa-field">
                    <label><b>4</b> User</label>
                    <div class="sa-search">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" id="searchUser" class="sa-input" placeholder="Cari nama / username..." autocomplete="off">
                    </div>
                </div>
            </div>

            <div class="sa-meta"><span id="pathInfo"></span><b id="userCount"></b></div>
            <div id="userList" class="sa-users"></div>

            <div class="sa-left-foot">
                <form id="exportAllForm" method="POST" action="{{ route('setting.access.exportAll') }}">
                    @csrf
                    <input type="hidden" name="usernames" id="exportUsernames">
                    <input type="hidden" name="group" id="exportGroup">
                    <input type="hidden" name="area" id="exportArea">
                    <input type="hidden" name="unit" id="exportUnit">
                    <input type="hidden" name="search" id="exportSearch">
                    <button type="submit" id="exportAllBtn" class="sa-btn sm"><i class="fas fa-file-export"></i> Export user terfilter</button>
                </form>
            </div>
        </aside>

        {{-- ================= KANAN: PENGATURAN AKSES ================= --}}
        <section class="sa-card">

            {{-- BAR ATAS: mode + aksi --}}
            <div class="sa-bar">
                <div class="sa-seg" id="modeSwitch" role="tablist">
                    <button type="button" role="tab" data-mode="single" aria-selected="true"><i class="fas fa-user"></i> Per user</button>
                    <button type="button" role="tab" data-mode="bulk" aria-selected="false"><i class="fas fa-users"></i> Massal <span class="sa-badge" id="modeBulkBadge">0</span></button>
                </div>

                <div class="sa-ctx" id="barSingle">
                    @if($username)
                        <div class="sa-who">
                            <div class="sa-av">{{ $selInit }}</div>
                            <div>
                                <strong>{{ $selName }}</strong>
                                <small>
                                    {{ $username }}
                                    @if($sel && ($sel->group_company || $sel->office_area || $sel->unit))
                                        • {{ $sel->group_company ?? '-' }} › {{ $sel->office_area ?? '-' }} › {{ $sel->unit ?? '-' }}
                                    @endif
                                </small>
                            </div>
                        </div>
                        <span id="dirtyBadge" class="sa-pill dirty" hidden>Belum disimpan</span>
                        <a href="{{ route('setting.access.export', ['username' => $username]) }}" class="sa-btn"><i class="fas fa-file-export"></i> Export</a>
                        <button type="submit" form="accessForm" class="sa-btn primary"><i class="fas fa-floppy-disk"></i> Simpan</button>
                    @endif
                </div>

                <div class="sa-ctx" id="barBulk" hidden>
                    <div class="sa-who">
                        <div class="sa-av" style="background:#fef3c7;color:#b45309"><i class="fas fa-users-gear"></i></div>
                        <div>
                            <strong>Terapkan ke <span id="bulkCount">0</span> user</strong>
                            <small id="bulkPath"></small>
                        </div>
                    </div>
                    <span id="bulkSummary" class="sa-pill">Belum ada perubahan</span>
                    <button type="button" id="bulkOpenMenu" class="sa-btn warn" title="Set semua akses Menu = Aktif"><i class="fas fa-lock-open"></i> Buka semua menu</button>
                    <button type="submit" form="bulkForm" id="bulkSubmit" class="sa-btn primary"><i class="fas fa-paper-plane"></i> Terapkan</button>
                </div>
            </div>

            {{-- ===== MODE PER USER ===== --}}
            <div class="sa-mode" id="singleMode">
            @if(!$username)
                <div class="sa-blank">
                    <div class="ic"><i class="fas fa-user-shield"></i></div>
                    <h3>Belum ada user dipilih</h3>
                    <p>Pilih group, area, unit, lalu klik nama user di daftar kiri. Atau pakai tab <b>Massal</b> untuk membuka akses banyak user sekaligus.</p>
                </div>
            @else
                <form id="accessForm" method="POST" action="{{ route('setting.access.store') }}">
                    @csrf
                    <input type="hidden" name="username" value="{{ $username }}">

                    <div class="sa-tools">
                        <div class="sa-seg" role="tablist">
                            @foreach($sections as $i => $s)
                                <button type="button" role="tab" data-tab="{{ $s['key'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                                    <i class="fas {{ $s['icon'] }}"></i> {{ $s['title'] }}
                                    <span class="sa-badge tab-count">0/{{ $s['cols']->count() }}</span>
                                </button>
                            @endforeach
                        </div>
                        <div class="sa-search">
                            <i class="fas fa-magnifying-glass"></i>
                            <input type="text" id="findAccess" class="sa-input" placeholder="Cari pengaturan akses..." autocomplete="off">
                        </div>
                        <button type="button" id="selectAllBtn" class="sa-btn">Pilih semua</button>
                    </div>

                    <div class="sa-body">
                        @foreach($sections as $i => $s)
                            <div data-panel="{{ $s['key'] }}" {{ $i === 0 ? '' : 'hidden' }}>
                                <div class="sa-grid">
                                    @forelse($s['cols'] as $field)
                                        @php
                                            $label   = ucwords(str_replace('_', ' ', $field));
                                            $checked = !empty(data_get($s['data'], $field));
                                        @endphp
                                        <label class="sa-row" data-on="{{ $checked ? '1' : '0' }}" data-label="{{ strtolower($label . ' ' . $field) }}" title="{{ $field }}">
                                            <span class="sa-row-t">{{ $label }}</span>
                                            <input type="checkbox" class="sa-cb access-checkbox" name="{{ $s['field'] }}[{{ $field }}]" {{ $checked ? 'checked' : '' }}>
                                            <span class="sa-sw"></span>
                                        </label>
                                    @empty
                                        <p class="sa-nomatch" style="grid-column:1/-1">Tidak ada kolom akses.</p>
                                    @endforelse
                                </div>
                                <p class="sa-nomatch no-match" hidden>Tidak ada pengaturan yang cocok.</p>
                            </div>
                        @endforeach
                    </div>
                </form>
            @endif
            </div>

            {{-- ===== MODE MASSAL ===== --}}
            <div class="sa-mode" id="bulkMode" hidden>
                <form id="bulkForm" method="POST" action="{{ route('setting.access.bulk') }}">
                    @csrf
                    <input type="hidden" name="usernames" id="bulkUsernames">

                    <div class="sa-tools">
                        <div class="sa-seg" role="tablist">
                            @foreach($sections as $i => $s)
                                <button type="button" role="tab" data-btab="{{ $s['key'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                                    <i class="fas {{ $s['icon'] }}"></i> {{ $s['title'] }}
                                    <span class="sa-badge btab-count">0 diubah</span>
                                </button>
                            @endforeach
                        </div>
                        <div class="sa-search">
                            <i class="fas fa-magnifying-glass"></i>
                            <input type="text" id="bulkFind" class="sa-input" placeholder="Cari pengaturan akses..." autocomplete="off">
                        </div>
                        <button type="button" class="sa-btn sm" data-bulk-all="1" style="color:#1d4ed8">Aktifkan semua</button>
                        <button type="button" class="sa-btn sm" data-bulk-all="0" style="color:#dc2626">Matikan semua</button>
                        <button type="button" class="sa-btn sm" data-bulk-all="keep">Reset</button>
                    </div>
                    <p class="sa-hint"><b>Biarkan</b> = tidak diubah · <b>Aktif</b> = diberikan ke semua user terfilter · <b>Mati</b> = dicabut dari semua user terfilter.</p>

                    <div class="sa-body">
                        @foreach($sections as $i => $s)
                            <div data-bpanel="{{ $s['key'] }}" {{ $i === 0 ? '' : 'hidden' }}>
                                <div class="sa-grid wide">
                                    @forelse($s['cols'] as $field)
                                        @php $label = ucwords(str_replace('_', ' ', $field)); @endphp
                                        <div class="sa-brow" data-state="keep" data-label="{{ strtolower($label . ' ' . $field) }}" title="{{ $field }}">
                                            <span class="sa-row-t">{{ $label }}</span>
                                            <div class="sa-tri" role="radiogroup" aria-label="{{ $label }}">
                                                <label><input type="radio" class="bulk-radio" name="{{ $s['field'] }}[{{ $field }}]" value="keep" checked><span class="k">Biarkan</span></label>
                                                <label><input type="radio" class="bulk-radio" name="{{ $s['field'] }}[{{ $field }}]" value="1"><span class="on">Aktif</span></label>
                                                <label><input type="radio" class="bulk-radio" name="{{ $s['field'] }}[{{ $field }}]" value="0"><span class="off">Mati</span></label>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="sa-nomatch" style="grid-column:1/-1">Tidak ada kolom akses.</p>
                                    @endforelse
                                </div>
                                <p class="sa-nomatch no-match" hidden>Tidak ada pengaturan yang cocok.</p>
                            </div>
                        @endforeach
                    </div>
                </form>
            </div>
        </section>
    </div>

    {{-- MODAL KONFIRMASI MASSAL --}}
    <div id="bModal" class="sa-modal" hidden role="dialog" aria-modal="true" aria-labelledby="bModalTitle">
        <div id="bBackdrop" class="sa-modal-bg"></div>
        <div class="sa-dialog">
            <h3 id="bModalTitle">Terapkan akses massal?</h3>
            <dl>
                <div><dt>Target</dt><dd id="bmTarget" style="font-weight:700"></dd></div>
                <div><dt>Filter</dt><dd id="bmPath"></dd></div>
                <div><dt>Dashboard</dt><dd id="bmDash"></dd></div>
                <div><dt>Menu</dt><dd id="bmMenu"></dd></div>
            </dl>
            <p id="bmWarn" class="sa-warnbox" hidden></p>
            <div class="sa-dialog-act">
                <button type="button" id="bmCancel" class="sa-btn">Batal</button>
                <button type="button" id="bmConfirm" class="sa-btn primary">Ya, terapkan</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const users    = @json($users);
    const selected = @json($username) || '';
    const $ = id => document.getElementById(id);

    const input = $('searchUser'), list = $('userList'), countEl = $('userCount'), pathEl = $('pathInfo');
    const fGroup = $('filterGroup'), fArea = $('filterArea'), fUnit = $('filterUnit');
    const LIMIT = 100, STORE_KEY = 'setting-access-filters', MODE_KEY = 'setting-access-mode';
    let dirty = false;
    let onListRendered = null;

    // ---------- simpan / pulihkan filter ----------
    function saveState() {
        try { sessionStorage.setItem(STORE_KEY, JSON.stringify({ q: input.value, group: fGroup.value, area: fArea.value, unit: fUnit.value })); } catch (e) {}
    }
    function loadState() {
        try { return JSON.parse(sessionStorage.getItem(STORE_KEY) || '{}'); } catch (e) { return {}; }
    }

    // ---------- filter berjenjang ----------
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
            .forEach(([v, c]) => sel.add(new Option((String(v).trim() || '(kosong)') + ' (' + c + ')', v)));
        sel.value = items.has(wanted) ? wanted : '';
        sel.disabled = items.size === 0;
    }
    function refreshFilters(want) {
        want = want || {};
        fillSelect(fGroup, countBy(users, 'group_company'), 'Semua group (' + users.length + ' user)', want.group);
        const inGroup = users.filter(u => !fGroup.value || u.group_company === fGroup.value);
        fillSelect(fArea, countBy(inGroup, 'office_area'), fGroup.value ? 'Semua area di group ini' : 'Semua area', want.area);
        const inArea = inGroup.filter(u => !fArea.value || u.office_area === fArea.value);
        fillSelect(fUnit, countBy(inArea, 'unit'), fArea.value ? 'Semua unit di area ini' : 'Semua unit', want.unit);
    }

    function getFilteredUsers() {
        const q = input.value.toLowerCase().trim();
        return users.filter(u => {
            const text = ((u.nama_pelanggan || '') + ' ' + (u.username_pelanggan || '')).toLowerCase();
            return (!q || text.includes(q))
                && (!fGroup.value || u.group_company === fGroup.value)
                && (!fArea.value  || u.office_area === fArea.value)
                && (!fUnit.value  || u.unit === fUnit.value);
        });
    }
    const initials = n => (n || '?').trim().split(/\s+/).slice(0, 2).map(s => s[0]).join('').toUpperCase();
    const pathParts = () => [fGroup.value, fArea.value, fUnit.value].map(v => String(v).trim()).filter(Boolean);

    function renderList() {
        const filtered = getFilteredUsers();
        countEl.textContent = filtered.length + ' user';
        pathEl.textContent = pathParts().join(' › ') || 'Semua user';
        list.replaceChildren();
        if (onListRendered) onListRendered(filtered.length);

        if (!filtered.length) {
            const e = document.createElement('div');
            e.className = 'sa-empty'; e.textContent = 'Tidak ada user yang cocok.';
            list.appendChild(e); return;
        }
        filtered.slice(0, LIMIT).forEach(u => {
            const active = String(u.username_pelanggan) === String(selected);
            const a = document.createElement('a');
            a.href = '?username=' + encodeURIComponent(u.username_pelanggan);
            a.className = 'sa-user' + (active ? ' active' : '');
            if (active) a.setAttribute('aria-current', 'true');

            const av = document.createElement('span'); av.className = 'sa-av'; av.textContent = initials(u.nama_pelanggan);
            const t = document.createElement('span'); t.className = 'sa-user-t';
            const n = document.createElement('strong'); n.textContent = u.nama_pelanggan;
            const m = document.createElement('small'); m.textContent = u.username_pelanggan + (u.unit ? ' • ' + u.unit : '');
            t.append(n, m); a.append(av, t);

            a.addEventListener('click', e => {
                if (dirty && !confirm('Perubahan belum disimpan. Tetap pindah user?')) { e.preventDefault(); return; }
                try { sessionStorage.setItem(MODE_KEY, 'single'); } catch (x) {}
            });
            list.appendChild(a);
        });
        if (filtered.length > LIMIT) {
            const more = document.createElement('div');
            more.className = 'sa-empty'; more.style.padding = '.5rem';
            more.textContent = 'dan ' + (filtered.length - LIMIT) + ' lainnya — persempit dengan filter / pencarian';
            list.appendChild(more);
        }
    }

    function onFilterChange() { refreshFilters(); saveState(); renderList(); }
    [fGroup, fArea, fUnit].forEach(el => el.addEventListener('change', onFilterChange));
    input.addEventListener('input', () => { saveState(); renderList(); });
    input.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    $('resetFilter').addEventListener('click', () => {
        input.value = '';
        refreshFilters({ group: '', area: '', unit: '' });
        saveState(); renderList(); input.focus();
    });

    (function init() {
        const s = loadState();
        input.value = s.q || '';
        refreshFilters({ group: s.group || '', area: s.area || '', unit: s.unit || '' });
        renderList();
        const act = list.querySelector('[aria-current]');
        if (act) list.scrollTop = Math.max(0, act.offsetTop - 60);
    })();

    // ---------- export user terfilter ----------
    $('exportAllForm').addEventListener('submit', e => {
        e.preventDefault();
        const f = getFilteredUsers();
        if (!f.length) { alert('Tidak ada user yang sesuai filter.'); return; }
        $('exportUsernames').value = JSON.stringify(f.map(u => u.username_pelanggan));
        $('exportGroup').value = fGroup.value; $('exportArea').value = fArea.value;
        $('exportUnit').value = fUnit.value;   $('exportSearch').value = input.value.trim();
        e.target.submit();
    });

    // =====================================================
    //  MODE PER USER
    // =====================================================
    const form = $('accessForm');
    if (form) {
        const tabs = [...form.querySelectorAll('[data-tab]')];
        const panels = [...form.querySelectorAll('[data-panel]')];
        const selectAllBtn = $('selectAllBtn');
        let activeTab = tabs[0].dataset.tab;
        const panelOf = k => panels.find(p => p.dataset.panel === k);
        const rowsOf = p => [...p.querySelectorAll('.sa-row')];
        const visibleRows = p => rowsOf(p).filter(r => !r.hidden);
        const cbOf = r => r.querySelector('.access-checkbox');

        function updateCounts() {
            tabs.forEach(t => {
                const rows = rowsOf(panelOf(t.dataset.tab));
                t.querySelector('.tab-count').textContent = rows.filter(r => cbOf(r).checked).length + '/' + rows.length;
            });
            const rows = visibleRows(panelOf(activeTab));
            const allOn = rows.length > 0 && rows.every(r => cbOf(r).checked);
            selectAllBtn.textContent = allOn ? 'Hapus semua' : 'Pilih semua';
            selectAllBtn.disabled = rows.length === 0;
        }
        function showTab(k) {
            activeTab = k;
            tabs.forEach(t => t.setAttribute('aria-selected', t.dataset.tab === k ? 'true' : 'false'));
            panels.forEach(p => p.hidden = p.dataset.panel !== k);
            updateCounts();
        }
        function setDirty() { dirty = true; $('dirtyBadge').hidden = false; }

        tabs.forEach(t => t.addEventListener('click', () => showTab(t.dataset.tab)));
        form.addEventListener('change', e => {
            if (!e.target.classList.contains('access-checkbox')) return;
            e.target.closest('.sa-row').dataset.on = e.target.checked ? '1' : '0';
            setDirty(); updateCounts();
        });
        selectAllBtn.addEventListener('click', () => {
            const rows = visibleRows(panelOf(activeTab));
            const target = !rows.every(r => cbOf(r).checked);
            rows.forEach(r => { cbOf(r).checked = target; r.dataset.on = target ? '1' : '0'; });
            setDirty(); updateCounts();
        });
        $('findAccess').addEventListener('input', function () {
            const q = this.value.toLowerCase().trim(), shown = {};
            panels.forEach(p => {
                let n = 0;
                rowsOf(p).forEach(r => { const ok = !q || r.dataset.label.includes(q); r.hidden = !ok; if (ok) n++; });
                shown[p.dataset.panel] = n;
                p.querySelector('.no-match').hidden = n > 0 || rowsOf(p).length === 0;
            });
            if (q && shown[activeTab] === 0) {
                const other = Object.keys(shown).find(k => shown[k] > 0);
                if (other) { showTab(other); return; }
            }
            updateCounts();
        });
        form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.id === 'findAccess') e.preventDefault(); });
        form.addEventListener('submit', () => { dirty = false; });
        updateCounts();
    }

    // =====================================================
    //  MODE MASSAL
    // =====================================================
    const modeBtns = [...document.querySelectorAll('#modeSwitch [data-mode]')];
    const singleEl = $('singleMode'), bulkEl = $('bulkMode');
    const barSingle = $('barSingle'), barBulk = $('barBulk');
    const bform = $('bulkForm');
    const btabs = [...bform.querySelectorAll('[data-btab]')];
    const bpanels = [...bform.querySelectorAll('[data-bpanel]')];
    const submitBtn = $('bulkSubmit');
    const modal = $('bModal');
    let bActive = btabs[0].dataset.btab;
    let mode = 'single';
    try { mode = sessionStorage.getItem(MODE_KEY) === 'bulk' ? 'bulk' : 'single'; } catch (e) {}

    const bPanelOf = k => bpanels.find(p => p.dataset.bpanel === k);
    const bRows = p => [...p.querySelectorAll('.sa-brow')];
    const bVisible = p => bRows(p).filter(r => !r.hidden);
    const valueOf = r => r.querySelector('.bulk-radio:checked').value;
    const currentCount = () => getFilteredUsers().length;
    const pathText = () => {
        const parts = pathParts();
        const q = input.value.trim();
        return parts.join(' › ') + (q ? (parts.length ? ' ' : '') + '“' + q + '”' : '');
    };
    function counts(key) {
        const rows = bRows(bPanelOf(key));
        return { on: rows.filter(r => valueOf(r) === '1').length, off: rows.filter(r => valueOf(r) === '0').length };
    }

    function refreshBulk() {
        let on = 0, off = 0;
        btabs.forEach(t => {
            const c = counts(t.dataset.btab); on += c.on; off += c.off;
            t.querySelector('.btab-count').textContent = (c.on + c.off) ? (c.on + ' aktif · ' + c.off + ' mati') : '0 diubah';
        });
        const n = currentCount();
        $('bulkCount').textContent = n;
        $('modeBulkBadge').textContent = n;
        $('bulkPath').textContent = pathText() ? 'Filter: ' + pathText() : 'Tanpa filter — berlaku untuk SEMUA user';
        const sum = $('bulkSummary');
        sum.textContent = (on + off) ? (on + ' diaktifkan · ' + off + ' dimatikan') : 'Belum ada perubahan';
        sum.className = 'sa-pill' + ((on + off) ? ' info' : '');
        submitBtn.disabled = (on + off) === 0 || n === 0;
    }
    onListRendered = refreshBulk;

    function applyMode(m) {
        mode = m;
        try { sessionStorage.setItem(MODE_KEY, m); } catch (e) {}
        modeBtns.forEach(b => b.setAttribute('aria-selected', b.dataset.mode === m ? 'true' : 'false'));
        singleEl.hidden = m === 'bulk'; barSingle.hidden = m === 'bulk';
        bulkEl.hidden = m !== 'bulk';   barBulk.hidden = m !== 'bulk';
        if (m === 'bulk') refreshBulk();
    }
    modeBtns.forEach(b => b.addEventListener('click', () => {
        if (b.dataset.mode === mode) return;
        if (mode === 'single' && dirty && !confirm('Perubahan belum disimpan. Tetap pindah ke mode massal?')) return;
        applyMode(b.dataset.mode);
    }));

    function showBTab(k) {
        bActive = k;
        btabs.forEach(t => t.setAttribute('aria-selected', t.dataset.btab === k ? 'true' : 'false'));
        bpanels.forEach(p => p.hidden = p.dataset.bpanel !== k);
    }
    btabs.forEach(t => t.addEventListener('click', () => showBTab(t.dataset.btab)));

    function setRow(r, v) { r.querySelector('.bulk-radio[value="' + v + '"]').checked = true; r.dataset.state = v; }
    bform.addEventListener('change', e => {
        if (!e.target.classList.contains('bulk-radio')) return;
        e.target.closest('.sa-brow').dataset.state = e.target.value;
        refreshBulk();
    });
    bform.querySelectorAll('[data-bulk-all]').forEach(btn => btn.addEventListener('click', () => {
        bVisible(bPanelOf(bActive)).forEach(r => setRow(r, btn.dataset.bulkAll));
        refreshBulk();
    }));
    $('bulkOpenMenu').addEventListener('click', () => {
        bRows(bPanelOf('menu')).forEach(r => setRow(r, '1'));
        showBTab('menu'); refreshBulk();
    });
    $('bulkFind').addEventListener('input', function () {
        const q = this.value.toLowerCase().trim(), shown = {};
        bpanels.forEach(p => {
            let n = 0;
            bRows(p).forEach(r => { const ok = !q || r.dataset.label.includes(q); r.hidden = !ok; if (ok) n++; });
            shown[p.dataset.bpanel] = n;
            p.querySelector('.no-match').hidden = n > 0 || bRows(p).length === 0;
        });
        if (q && shown[bActive] === 0) {
            const other = Object.keys(shown).find(k => shown[k] > 0);
            if (other) showBTab(other);
        }
    });
    bform.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.id === 'bulkFind') e.preventDefault(); });

    // konfirmasi + submit
    const closeModal = () => { modal.hidden = true; };
    bform.addEventListener('submit', e => {
        e.preventDefault();
        const n = currentCount();
        if (!n) { alert('Tidak ada user yang sesuai filter.'); return; }
        const d = counts('dash'), m = counts('menu');
        if (!(d.on + d.off + m.on + m.off)) { alert('Belum ada akses yang diubah.'); return; }
        const fmt = c => (c.on + c.off) ? (c.on + ' diaktifkan, ' + c.off + ' dimatikan') : 'tidak diubah';
        $('bmTarget').textContent = n + ' user';
        $('bmPath').textContent = pathText() || 'Tanpa filter (semua user)';
        $('bmDash').textContent = fmt(d);
        $('bmMenu').textContent = fmt(m);
        const warn = [];
        if (!pathText()) warn.push('Tidak ada filter: perubahan berlaku untuk SEMUA user.');
        if (d.off + m.off) warn.push('Akses berstatus "Mati" akan dicabut dari semua user target.');
        $('bmWarn').textContent = warn.join(' ');
        $('bmWarn').hidden = !warn.length;
        modal.hidden = false;
        $('bmConfirm').focus();
    });
    $('bmConfirm').addEventListener('click', function () {
        $('bulkUsernames').value = JSON.stringify(getFilteredUsers().map(u => u.username_pelanggan));
        this.disabled = true; this.textContent = 'Memproses…';
        bform.submit();
    });
    $('bmCancel').addEventListener('click', closeModal);
    $('bBackdrop').addEventListener('click', closeModal);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

    // pesan flash hilang otomatis
    document.querySelectorAll('[data-flash]').forEach(el => setTimeout(() => {
        el.style.opacity = '0'; setTimeout(() => el.remove(), 400);
    }, 6000));

    applyMode(mode);
    refreshBulk();
})();
</script>
@endsection
