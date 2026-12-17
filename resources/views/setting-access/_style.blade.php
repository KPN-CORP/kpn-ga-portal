<style>
    /* ===== Windows 11 (Fluent) look ===== */
    .w11 { --w11-accent:#0067c0; --w11-accent-hover:#1975c5; --w11-accent-press:#3183ca;
           --w11-card:#fff; --w11-stroke:#e5e5e5; --w11-text:#1a1a1a; --w11-text2:#616161;
           --w11-fill:#f5f5f5; --w11-fill-hover:#ececec;
           font-family:'Segoe UI Variable','Segoe UI',Inter,system-ui,sans-serif; color:var(--w11-text); }
    .w11 .card { background:var(--w11-card); border:1px solid var(--w11-stroke); border-radius:8px; box-shadow:0 1px 2px rgba(0,0,0,.04); }
    .w11 .row { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:12px 16px; min-height:52px; border-top:1px solid var(--w11-stroke); transition:background .12s; }
    .w11 .row:first-child { border-top:0; }
    .w11 .row:hover { background:var(--w11-fill); }
    .w11 .row-title { font-size:14px; }
    .w11 .row-sub { font-size:12px; color:var(--w11-text2); }

    /* inputs */
    .w11 .field { width:100%; height:34px; padding:0 10px; font-size:14px; background:#fff; border:1px solid var(--w11-stroke);
                  border-bottom-color:#8a8a8a; border-radius:4px; outline:none; transition:border-color .12s; }
    .w11 .field:hover { background:var(--w11-fill); }
    .w11 .field:focus { background:#fff; border-bottom:2px solid var(--w11-accent); padding-bottom:0; }
    .w11 select.field { appearance:none; padding-right:28px;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath d='M2 4l4 4 4-4' fill='none' stroke='%23616161' stroke-width='1.4' stroke-linecap='round'/%3E%3C/svg%3E");
        background-repeat:no-repeat; background-position:right 10px center; }

    /* buttons */
    .w11 .btn { height:32px; padding:0 14px; font-size:14px; border-radius:4px; border:1px solid var(--w11-stroke); border-bottom-color:#c8c8c8;
                background:#fff; color:var(--w11-text); cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:background .1s; text-decoration:none; white-space:nowrap; }
    .w11 .btn:hover { background:var(--w11-fill-hover); }
    .w11 .btn:active { background:#e0e0e0; color:var(--w11-text2); }
    .w11 .btn-accent { background:var(--w11-accent); border-color:var(--w11-accent); color:#fff; }
    .w11 .btn-accent:hover { background:var(--w11-accent-hover); }
    .w11 .btn-accent:active { background:var(--w11-accent-press); color:#e8f1fa; }
    .w11 .btn:disabled { opacity:.45; pointer-events:none; }

    /* ===== toggle switch ala Windows 11 ===== */
    .w11-switch { position:relative; display:inline-flex; align-items:center; gap:12px; cursor:pointer; user-select:none; flex-shrink:0; }
    .w11-switch input { position:absolute; opacity:0; width:100%; height:100%; margin:0; cursor:pointer; z-index:1; }
    .w11-switch .state { font-size:13px; min-width:28px; text-align:right; color:var(--w11-text); }
    .w11-switch .track { position:relative; width:40px; height:20px; border-radius:10px; border:1px solid #707070; background:transparent;
                         transition:background .15s, border-color .15s; flex-shrink:0; }
    .w11-switch .thumb { position:absolute; top:50%; left:4px; width:12px; height:12px; margin-top:-6px; border-radius:50%; background:#5c5c5c;
                         transition:left .15s cubic-bezier(.4,0,.2,1), width .15s, height .15s, margin-top .15s, background .15s; }
    .w11-switch:hover .track { background:rgba(0,0,0,.04); }
    .w11-switch:hover .thumb { width:14px; height:14px; margin-top:-7px; }
    .w11-switch:active .thumb { width:17px; height:14px; margin-top:-7px; }
    .w11-switch input:checked ~ .track { background:var(--w11-accent); border-color:var(--w11-accent); }
    .w11-switch input:checked ~ .track .thumb { left:23px; background:#fff; }
    .w11-switch:hover input:checked ~ .track { background:var(--w11-accent-hover); }
    .w11-switch:hover input:checked ~ .track .thumb { left:21px; }
    .w11-switch:active input:checked ~ .track .thumb { left:20px; }
    .w11-switch input:focus-visible ~ .track { outline:2px solid #1a1a1a; outline-offset:2px; }
    .w11-switch input:disabled { cursor:not-allowed; }
    .w11-switch input:disabled ~ .track { opacity:.4; }
    .w11-switch input:disabled ~ .state { opacity:.4; }

    /* segmented (Biarkan / On / Off) & pivot tabs */
    .w11 .seg { display:inline-flex; background:var(--w11-fill); border:1px solid var(--w11-stroke); border-radius:6px; padding:2px; gap:2px; }
    .w11 .seg label { position:relative; cursor:pointer; }
    .w11 .seg input { position:absolute; opacity:0; inset:0; margin:0; cursor:pointer; }
    .w11 .seg span { display:block; padding:3px 12px; font-size:13px; border-radius:4px; color:var(--w11-text2); transition:background .1s; }
    .w11 .seg label:hover span { background:rgba(0,0,0,.05); }
    .w11 .seg input:checked + span { background:#fff; color:var(--w11-text); box-shadow:0 1px 2px rgba(0,0,0,.15); }
    .w11 .seg input[value="1"]:checked + span { background:var(--w11-accent); color:#fff; }
    .w11 .seg input[value="0"]:checked + span { background:#c42b1c; color:#fff; }
    .w11 .seg input:focus-visible + span { outline:2px solid #1a1a1a; outline-offset:1px; }

    .w11 .pivot { display:flex; gap:24px; border-bottom:1px solid var(--w11-stroke); margin-bottom:16px; }
    .w11 .pivot button { position:relative; padding:8px 2px; font-size:14px; color:var(--w11-text2); background:none; border:0; cursor:pointer; }
    .w11 .pivot button.on { color:var(--w11-text); font-weight:600; }
    .w11 .pivot button.on::after { content:""; position:absolute; left:0; right:0; bottom:-1px; height:3px; border-radius:2px; background:var(--w11-accent); }

    /* checkbox */
    .w11 .cb { appearance:none; width:18px; height:18px; border:1px solid #707070; border-radius:4px; background:#fff; display:inline-grid; place-content:center; cursor:pointer; flex-shrink:0; margin:0; }
    .w11 .cb:hover { background:var(--w11-fill-hover); }
    .w11 .cb:checked, .w11 .cb:indeterminate { background:var(--w11-accent); border-color:var(--w11-accent); }
    .w11 .cb:checked::after { content:""; width:5px; height:9px; border:solid #fff; border-width:0 2px 2px 0; transform:rotate(45deg) translate(-1px,-1px); }
    .w11 .cb:indeterminate::after { content:""; width:8px; height:2px; background:#fff; }

    /* infobar */
    .w11 .infobar { display:flex; align-items:center; gap:10px; padding:10px 14px; border-radius:4px; font-size:14px; border:1px solid; }
    .w11 .infobar.ok  { background:#dff6dd; border-color:#c4e8c0; }
    .w11 .infobar.err { background:#fde7e9; border-color:#f4c7cb; }
    .w11 .infobar.warn{ background:#fff4ce; border-color:#f0e0a0; }

    /* user list */
    .w11 .ulist { max-height:340px; overflow-y:auto; }
    .w11 .uitem { display:flex; align-items:center; gap:12px; padding:8px 14px; border-top:1px solid var(--w11-stroke); cursor:pointer; position:relative; }
    .w11 .uitem:first-child { border-top:0; }
    .w11 .uitem:hover { background:var(--w11-fill); }
    .w11 .uitem.sel { background:#e8f1fa; }
    .w11 .uitem.sel::before { content:""; position:absolute; left:0; top:10px; bottom:10px; width:3px; border-radius:2px; background:var(--w11-accent); }
    .w11 .avatar { width:32px; height:32px; border-radius:50%; background:#dbe8f6; color:var(--w11-accent); font-size:12px; font-weight:600; display:grid; place-content:center; flex-shrink:0; }

    /* expander */
    .w11 .exp-head { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 16px; }
    .w11 .exp-toggle { display:flex; align-items:center; gap:10px; background:none; border:0; cursor:pointer; text-align:left; padding:0; color:inherit; }
    .w11 .chev { transition:transform .2s; color:var(--w11-text2); }
    .w11 .exp.closed .chev { transform:rotate(-90deg); }
    .w11 .exp.closed .exp-body { display:none; }
    .w11 .exp-body { border-top:1px solid var(--w11-stroke); }

    .w11 .savebar { position:sticky; bottom:12px; z-index:20; display:flex; align-items:center; justify-content:space-between; gap:12px;
                    padding:10px 16px; background:rgba(255,255,255,.92); backdrop-filter:blur(14px); border:1px solid var(--w11-stroke); border-radius:8px;
                    box-shadow:0 8px 24px rgba(0,0,0,.14); }

    /* dialog */
    .w11-dialog { position:fixed; inset:0; z-index:100; background:rgba(0,0,0,.35); display:none; align-items:center; justify-content:center; padding:16px; }
    .w11-dialog.open { display:flex; }
    .w11-dialog .box { background:#f9f9f9; border:1px solid var(--w11-stroke); border-radius:8px; width:100%; max-width:440px; box-shadow:0 16px 48px rgba(0,0,0,.3); font-family:'Segoe UI Variable','Segoe UI',Inter,sans-serif; }
    .w11-dialog .body { padding:24px; }
    .w11-dialog .foot { display:flex; gap:8px; padding:16px 24px; background:#f0f0f0; border-top:1px solid var(--w11-stroke); border-radius:0 0 8px 8px; }
    .w11-dialog .foot > * { flex:1; justify-content:center; }


    /* ===== layout kiri-kanan ===== */
    .w11 .lay { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; align-items:start; }
    @media (min-width:1024px){ .w11 .lay { grid-template-columns:360px minmax(0,1fr); } .w11 .side { position:sticky; top:12px; } }
    .w11 .side .ulist { max-height:calc(100vh - 430px); min-height:240px; }
    @media (max-width:1023px){ .w11 .side .ulist { max-height:300px; min-height:0; } }
    /* kolom mengalir (bukan grid): kotak pendek langsung diikuti kotak berikutnya, tidak ada ruang kosong di bawahnya */
    .w11 .acc-grid { column-gap:16px; }
    @media (min-width:1280px){ .w11 .acc-grid { columns:2; } }
    .w11 .acc-grid .card { break-inside:avoid; margin-bottom:16px; }
    .w11 .flabel { font-size:12px; color:var(--w11-text2); margin:0 0 4px; display:block; }

    @media (max-width:640px){ .w11 .savebar { flex-wrap:wrap; } .w11 [data-bulk-section] .exp-head, .w11 [data-bulk-section] .row { flex-wrap:wrap; } .w11 [data-bulk-section] .exp-head > div { flex-wrap:wrap; }
        .w11 .row { padding:10px 12px; } .w11 .seg span { padding:3px 9px; } }

    /* tab berupa tautan + kotak cari akses */
    .w11 .pivot { overflow-x:auto; }
    .w11 .pivot button, .w11 .pivot a { white-space:nowrap; }
    .w11 .pivot a { position:relative; padding:8px 2px; font-size:14px; color:var(--w11-text2); text-decoration:none; }
    .w11 .pivot a.on { color:var(--w11-text); font-weight:600; }
    .w11 .pivot a.on::after { content:""; position:absolute; left:0; right:0; bottom:0; height:3px; border-radius:2px; background:var(--w11-accent); }
    .w11 .jenis { font-size:11px; color:var(--w11-text2); border:1px solid var(--w11-stroke); border-radius:4px; padding:0 6px; margin-left:6px; white-space:nowrap; }
    .w11 .pane-filter { margin-bottom:16px; }
</style>
