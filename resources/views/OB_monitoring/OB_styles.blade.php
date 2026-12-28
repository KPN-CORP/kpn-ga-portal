{{-- Gaya utama = standar Founddesk (.fd). Di sini hanya komponen yang belum ada di sana. --}}
@include('founddesk.founddesk_styles')
<style>
@media(min-width:768px){.fd-btn.block{width:auto;min-width:170px;align-self:flex-start;justify-self:start}}
.fd [hidden]{display:none!important}
.fd-l:has(>.fd-in){margin-bottom:0}.fd-l>.fd-in{margin-top:6px;font-weight:400}
.fd-sec h2{margin:0;font-size:15px;font-weight:700}
.fd-chip.ob-abu{background:var(--ph);color:var(--mut)}
.ob-row{display:flex;flex-direction:row;align-items:center;gap:10px}.ob-grow{flex:1;min-width:0;overflow-wrap:anywhere}
.ob-g2,.ob-g3{display:grid;gap:12px;grid-template-columns:repeat(2,minmax(0,1fr))}.ob-g3{grid-template-columns:repeat(3,minmax(0,1fr))}
.ob-g3.ob-lipat{grid-template-columns:repeat(auto-fit,minmax(120px,1fr))}
/* Tombol berdampingan: di HP sama lebar, di layar lebar rapat kiri */
.ob-aksi{display:grid;gap:12px;grid-template-columns:repeat(2,minmax(0,1fr))}@media(min-width:768px){.ob-aksi{display:flex;flex-wrap:wrap}}
.ob-stack{display:grid;gap:12px;grid-template-columns:minmax(0,1fr)}
.ob-kartu{display:grid;gap:16px;align-items:start;grid-template-columns:repeat(auto-fill,minmax(min(100%,340px),1fr))}
.ob-item{padding:11px 0;border-top:1px solid var(--ln);font-size:14px}.ob-item:first-child{border-top:0}
.ob-pilih{display:block;background:var(--sf);border:1px solid var(--ln);border-radius:14px;padding:14px;color:var(--ink);font-weight:600;text-decoration:none}
.ob-pilih:hover{border-color:var(--pri)}.ob-pilih.selesai{background:var(--pt);border-color:transparent}.ob-pilih .fd-mt{display:block;font-weight:400;margin-top:2px}
.ob-lantai{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(125px,1fr))}
.ob-cek{display:flex;flex-wrap:wrap;gap:8px}.ob-cek label{display:flex;gap:7px;align-items:center;padding:9px 12px;border:1px solid var(--ln);border-radius:12px;font-size:14px;cursor:pointer}
.sw{position:relative;display:inline-block;width:48px;height:28px;flex:none}
.sw input{position:absolute;inset:0;width:100%;height:100%;opacity:0;margin:0;cursor:pointer;z-index:1}
.sw span{position:absolute;inset:0;border-radius:99px;background:#C3CECA;transition:.2s}
.sw span:after{content:"";position:absolute;width:22px;height:22px;left:3px;top:3px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:.2s}
.sw input:checked+span{background:#16A34A}.sw input:checked+span:after{transform:translateX(20px)}.sw input:focus-visible+span{outline:2px solid var(--pri);outline-offset:2px}
.foto{position:relative;display:grid;place-items:center;aspect-ratio:4/3;border:1.5px dashed var(--mut);border-radius:14px;background:var(--sf);color:var(--mut);font-size:12.5px;text-align:center;overflow:hidden;cursor:pointer}
.foto img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.foto input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer}
.foto .x{position:absolute;top:5px;right:5px;width:32px;height:32px;border:0;border-radius:10px;background:rgba(8,16,14,.65);color:#fff;z-index:2;cursor:pointer}
.foto.muat{opacity:.5;pointer-events:none}

/* ===== Warna shift: Pagi = amber, Siang = biru. Dipakai konsisten di HP OB, Monitor, Master. ===== */
.ob-sh-pagi{--sh:#B45309;--sht:#FEF3C7;--shl:#FCD34D}.ob-sh-siang{--sh:#1D4ED8;--sht:#DBEAFE;--shl:#93C5FD}
.ob-h{margin:4px 0 -4px;font-size:15px;font-weight:700}
.ob-tag{display:inline-block;margin-left:6px;padding:2px 9px;border-radius:99px;background:var(--sht);color:var(--sh);font-size:12px;font-weight:700;vertical-align:middle}

/* Langkah bernomor */
.ob-step{display:flex;gap:12px;align-items:flex-start}.ob-step>span{flex:none;width:28px;height:28px;border-radius:50%;background:var(--ink);color:#fff;display:grid;place-items:center;font-weight:700;font-size:13px}
.ob-step h2{font-size:16px}.ob-step .fd-mt{margin-top:2px}

/* Pilih shift: dua kartu besar */
.ob-shiftpick{display:grid;gap:10px;grid-template-columns:repeat(2,minmax(0,1fr))}
.ob-shiftpick a{position:relative;display:flex;align-items:center;gap:12px;padding:16px;border:2px solid var(--ln);border-radius:16px;background:var(--sf);color:var(--ink);text-decoration:none;min-height:84px;transition:.15s}
.ob-shiftpick a>i:first-child{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--sht);color:var(--sh);font-size:20px;flex:none}
.ob-shiftpick b{display:block;font-size:16px}.ob-shiftpick small{display:block;font-size:12.5px;color:var(--mut)}
.ob-shiftpick em{position:absolute;top:-9px;left:14px;font-style:normal;font-size:11px;font-weight:700;background:var(--sh);color:#fff;padding:2px 8px;border-radius:99px}
.ob-shiftpick .ob-cnt{position:absolute;bottom:6px;right:12px;color:var(--pri);font-weight:600}
.ob-shiftpick .ob-on{display:none;position:absolute;top:10px;right:10px;color:var(--sh);font-size:18px}
.ob-shiftpick a.on{border-color:var(--sh);background:var(--sht);box-shadow:0 0 0 3px color-mix(in srgb,var(--sh) 18%,transparent)}.ob-shiftpick a.on .ob-on{display:block}
.ob-shiftpick a.on>i:first-child{background:var(--sh);color:#fff}
@media(max-width:420px){.ob-shiftpick a{flex-direction:column;align-items:flex-start;gap:8px;padding:14px}.ob-shiftpick .ob-cnt{position:static;margin-top:-4px}}

/* Pilih lantai: ubin besar */
.ob-flr{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(130px,1fr))}
.ob-flr a{display:flex;flex-direction:column;gap:2px;padding:14px;border:1.5px solid var(--ln);border-top:4px solid var(--sh);border-radius:14px;background:var(--sf);color:var(--ink);text-decoration:none;min-height:110px;transition:.15s}
.ob-flr a:hover{border-color:var(--sh)}
.ob-flr small{font-size:12px;color:var(--mut)}.ob-flr b{font-size:30px;line-height:1.1;letter-spacing:-.02em}
.ob-flr a>span:not(.fd-mt){margin-top:auto;font-size:12.5px;font-weight:600;color:var(--mut)}
.ob-flr a.selesai{background:var(--pt);border-color:transparent;border-top-color:#16A34A}.ob-flr a.selesai>span:not(.fd-mt){color:#15803D}

.ob-flr a.milik:not(.selesai){border-color:var(--shl);box-shadow:0 2px 8px color-mix(in srgb,var(--sh) 12%,transparent)}
.ob-sublbl{margin:2px 0 -4px;font-size:12.5px;font-weight:700;color:var(--sh);text-transform:uppercase;letter-spacing:.05em}
.ob-lain{border-top:1px dashed var(--ln);padding-top:10px}.ob-lain summary{font-size:13.5px;font-weight:600;cursor:pointer;color:var(--mut)}

/* Peringatan & info */
.ob-warn{display:flex;gap:10px;align-items:center;background:var(--at);color:var(--amb);border-radius:12px;padding:11px 14px;font-size:13.5px}
.ob-warn a{font-weight:700;color:var(--amb);white-space:nowrap}
.ob-rekan{display:flex;gap:10px;align-items:center;background:var(--it);color:var(--ind);border-radius:12px;padding:11px 14px;font-size:13.5px}

/* Banner konteks lantai + shift */
.ob-ctx{display:flex;align-items:center;gap:14px;background:var(--sh);color:#fff;border-radius:16px;padding:14px 18px}
.ob-ctx>i{width:46px;height:46px;border-radius:12px;background:rgba(255,255,255,.18);display:grid;place-items:center;font-size:21px;flex:none}
.ob-ctx small{display:block;font-size:12.5px;opacity:.85;text-transform:uppercase;letter-spacing:.06em;font-weight:600}
.ob-ctx b{display:block;font-size:22px;line-height:1.2}
.ob-ctx a{color:#fff;font-weight:600;font-size:13px;border:1px solid rgba(255,255,255,.5);border-radius:10px;padding:7px 12px;text-decoration:none}
.ob-ident summary{cursor:pointer;list-style:revert}.ob-ident summary .fd-mt{margin-left:6px}
.ob-vprev{background:var(--bg,#f4f6f5);border-radius:12px;padding:10px 12px;font-size:13px;display:flex;flex-direction:column;gap:3px}
.ob-sticky{position:sticky;top:8px;z-index:5;box-shadow:0 4px 14px rgba(14,27,24,.06)}
.ob-kirim{min-height:52px!important;font-size:15px}
@media(min-width:768px){.ob-kirim{width:100%!important;align-self:stretch!important}}

/* Progress */
.ob-prog{height:8px;border-radius:99px;background:var(--ph);overflow:hidden}.ob-prog>div{height:100%;background:#16A34A;border-radius:99px;transition:width .2s}
.ob-prog.w>div{background:#D97706}.ob-prog.ng>div{background:#DC2626}

/* Daftar tugas hasil laporan */
.ob-task{display:flex;gap:10px;align-items:center;padding:8px 0;border-top:1px solid var(--ln);font-size:14px}.ob-task:first-child{border-top:0}
.ob-task i.ok{color:#16A34A}.ob-task i.ng{color:#DC2626}
.ob-done{display:flex;gap:12px;align-items:center}.ob-done>i{font-size:28px;color:#16A34A}

/* Dialog konfirmasi */
.ob-dlg{border:0;border-radius:20px;padding:18px;width:min(440px,calc(100vw - 32px));box-shadow:0 20px 60px rgba(0,0,0,.25)}
.ob-dlg::backdrop{background:rgba(14,27,24,.5)}
.ob-dlg-sum{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px}.ob-dlg-sum div{background:var(--bg);border-radius:12px;padding:10px 12px}
.ob-dlg-sum span{display:block;font-size:12px;color:var(--mut)}.ob-dlg-sum b{font-size:22px}
.ob-dlg-list{margin:10px 0 0;padding-left:18px;font-size:13px;color:var(--red);max-height:160px;overflow:auto}

/* Monitor */
.ob-datebar{display:flex;gap:6px;align-items:center}.ob-datebar .fd-in{min-height:40px;width:auto}
.ob-tiles{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr))}
.ob-tile{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:14px 16px;display:flex;flex-direction:column;gap:4px}
.ob-tile span{font-size:12.5px;color:var(--mut);font-weight:500}.ob-tile b{font-size:28px;font-weight:700;letter-spacing:-.02em;line-height:1.15}.ob-tile b small{font-size:16px;color:var(--mut);font-weight:600}
.ob-tile em{font-style:normal;font-size:12px;color:var(--mut)}.ob-tile .ob-prog{margin:4px 0 2px}
.ob-tile.w{border-color:#FCD34D;background:#FFFBEB}.ob-tile.w b{color:var(--amb)}.ob-tile.ng b{color:var(--red)}
.ob-legend{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:12px;color:var(--mut)}.ob-legend span{display:inline-flex;align-items:center;gap:6px}
.ob-dot{display:inline-block;width:10px;height:10px;border-radius:50%;background:var(--ph);margin-right:4px;vertical-align:middle}.ob-legend .ob-dot{margin:0}
.ob-dot.st-terkirim,.ob-dot.baik{background:#16A34A}.ob-dot.st-belum,.ob-dot.cukup{background:#D97706}.ob-dot.kurang{background:#DC2626}.ob-dot.st-mulai{background:#94A3B8}.ob-dot.st-kosong{background:#E2E8F0}
.ob-matrix-wrap{overflow-x:auto;margin:0 -4px}
.ob-matrix{width:100%;border-collapse:separate;border-spacing:4px;font-size:13.5px}
.ob-matrix thead th{text-align:left;font-weight:600;font-size:13px;padding:4px 6px}.ob-matrix thead th small{display:block;font-weight:400;color:var(--mut);font-size:11.5px;margin-left:30px}
.ob-matrix tbody th{text-align:left;font-weight:600;padding:0 8px;white-space:nowrap;width:1%}
.ob-matrix td{padding:0;min-width:150px}
.ob-cell{display:flex;flex-direction:column;gap:1px;padding:9px 12px;border-radius:10px;text-decoration:none;color:var(--ink);border-left:4px solid;min-height:52px}
.ob-cell b{font-size:13px}.ob-cell span{font-size:12px;color:var(--mut)}.ob-cell span.ng{color:var(--red);font-weight:600}.ob-cell span.w{color:var(--amb);font-weight:600}
.ob-cell.st-terkirim{background:#F0FDF4;border-color:#16A34A}.ob-cell.st-terkirim b{color:#15803D}
.ob-cell.st-belum{background:#FFFBEB;border-color:#D97706}.ob-cell.st-belum b{color:var(--amb)}
.ob-cell.st-sebagian{background:#F7FEE7;border-color:#65A30D}.ob-cell.st-sebagian b{color:#4D7C0F}
.fd-chip.st-sebagian{background:#ECFCCB;color:#4D7C0F}.ob-dot.st-sebagian{background:#65A30D}
.ob-cell.st-mulai{background:#F8FAFC;border-color:#CBD5E1}.ob-cell.st-mulai b{color:#64748B}
.ob-cell.st-kosong{background:transparent;border-color:#E2E8F0}.ob-cell.st-kosong b{color:#94A3B8;font-weight:500}
.ob-cell:hover{filter:brightness(.97)}
.fd-chip.st-terkirim{background:#DCFCE7;color:#15803D}.fd-chip.st-belum{background:var(--at);color:var(--amb)}.fd-chip.st-mulai,.fd-chip.st-kosong{background:var(--ph);color:var(--mut)}
.ob-shdot{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:8px;background:var(--sht);color:var(--sh);font-size:12px;margin-right:6px;vertical-align:middle;flex:none}
.ob-det{scroll-margin-top:16px}.ob-det:target{outline:2px solid var(--pri);outline-offset:2px}
.ob-rep{display:flex;flex-direction:column;gap:8px;padding-top:12px;border-top:1px solid var(--ln)}
.ob-av{width:34px;height:34px;border-radius:50%;background:var(--it);color:var(--ind);display:grid;place-items:center;font-size:12.5px;font-weight:700;flex:none}
.ob-pct{font-size:15px}
.ob-tbl{width:100%;border-collapse:collapse;font-size:13.5px}.ob-tbl th{text-align:left;font-weight:500;color:var(--mut);font-size:12.5px;padding:8px 10px;border-bottom:1px solid var(--ln);white-space:nowrap}
.ob-tbl td{padding:10px;border-bottom:1px solid var(--ln);vertical-align:top}.ob-tbl tr:last-child td{border-bottom:0}.ob-tbl a{color:inherit}

/* KPI */
.ob-filter{gap:12px}.ob-presets{display:flex;flex-wrap:wrap;gap:6px}
.ob-presets a{padding:6px 12px;border-radius:99px;border:1px solid var(--ln);font-size:13px;color:var(--ink);text-decoration:none}.ob-presets a.on{background:var(--ink);color:#fff;border-color:var(--ink)}
.ob-filter-row{display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));align-items:end}
@media(max-width:520px){.ob-filter-row[style*=grid-template-columns]{grid-template-columns:1fr!important}}
.ob-kpi-top{display:grid;gap:16px;grid-template-columns:minmax(0,1fr)}
@media(min-width:1100px){.ob-kpi-top{grid-template-columns:minmax(0,5fr) minmax(0,7fr)}}
.ob-score{flex-direction:row!important;align-items:center;gap:20px!important}
@media(max-width:520px){.ob-score{flex-direction:column!important;align-items:flex-start}}
.ob-ring{--c:#94A3B8;flex:none;width:148px;height:148px;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--c) calc(var(--p)*1%),var(--ph) 0)}
.ob-ring>div{width:118px;height:118px;border-radius:50%;background:var(--sf);display:grid;place-items:center;align-content:center;text-align:center}
.ob-ring b{font-size:36px;line-height:1;letter-spacing:-.03em}.ob-ring small{font-size:12px;color:var(--mut)}
.k-baik{--c:#16A34A}.k-cukup{--c:#D97706}.k-kurang{--c:#DC2626}
.fd-chip.k-baik{background:#DCFCE7;color:#15803D}.fd-chip.k-cukup{background:var(--at);color:var(--amb)}.fd-chip.k-kurang{background:var(--rt);color:var(--red)}.fd-chip.k-abu{background:var(--ph);color:var(--mut)}
.ob-mini{display:flex;gap:18px;margin-top:12px;flex-wrap:wrap}.ob-mini span{display:block;font-size:12px;color:var(--mut)}.ob-mini b{font-size:18px}
.ob-inds{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
.ob-ind{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:14px 16px;display:flex;flex-direction:column;gap:6px;font-size:13.5px}
.ob-ind>b{font-size:26px;letter-spacing:-.02em}.ob-ind.mati{opacity:.6}
.ob-bb{font-size:11.5px;color:var(--mut);background:var(--bg);padding:2px 8px;border-radius:99px;white-space:nowrap}
.ob-delta{display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:600;color:var(--mut)}.ob-delta.up{color:#15803D}.ob-delta.dn{color:var(--red)}
.ob-trend{display:flex;align-items:flex-end;gap:3px;height:150px;padding-top:6px}
.ob-bar{flex:1;min-width:6px;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:4px}
.ob-bar>div{width:100%;max-width:26px;border-radius:5px 5px 2px 2px;background:#E2E8F0}
.ob-bar.cuti>div{background:#A5B4FC}.ob-dot.cuti{background:#A5B4FC}.ob-bar.baik>div{background:#16A34A}.ob-bar.cukup>div{background:#D97706}.ob-bar.kurang>div{background:#DC2626}
.ob-bar small{font-size:10.5px;color:var(--mut);height:14px}
/* HP: tren panjang cukup tampilkan tiap 3 tanggal supaya angka tidak bertumpuk */
@media(max-width:640px){.ob-trend{gap:2px}.ob-trend:has(>.ob-bar:nth-child(15))>.ob-bar:not(:nth-child(3n+1)) small{visibility:hidden}}
.ob-rank td:last-child,.ob-rank th:last-child{text-align:right}
.ob-hbar{display:flex;flex-direction:column;gap:5px;padding:8px 0;border-top:1px solid var(--ln);font-size:14px}.ob-hbar:first-of-type{border-top:0}
.fd-chip.ob-sifat-kurangi{background:var(--rt);color:var(--red)}.fd-chip.ob-sifat-abaikan{background:var(--ph);color:var(--mut)}.fd-chip.ob-sifat-vendor{background:var(--it);color:var(--ind)}

.ob-2{grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr))!important}
.ob-wait{display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-top:1px solid var(--ln);font-size:13.5px}.ob-wait:first-of-type{border-top:0}
.ob-wait .ob-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}

/* Baris judul + keterangan warna: turun ke bawah di layar sempit */
.ob-row:has(>.ob-legend){flex-wrap:wrap}.ob-row>h2.ob-grow{min-width:200px}
.ob-rank td:nth-child(2){white-space:nowrap}
@media(max-width:640px){
  .ob-matrix{border-spacing:3px}.ob-matrix td{min-width:0;width:42%}.ob-matrix tbody th{padding:0 4px;font-size:12.5px;white-space:normal}
  .ob-matrix thead th small{margin-left:0}.ob-cell{padding:8px 9px}.ob-cell span{font-size:11.5px}
}

/* Monitor: panel detail kanan (pola Founddesk) */
.ob-mon{align-items:start}
.ob-panel .ob-det{display:flex;flex-direction:column;gap:14px}.ob-panel .ob-det[hidden]{display:none}
@media(max-width:1023px){html .fd-panel.ob-panel,html.w11 .fd-panel.ob-panel{top:auto!important}}
.ob-ph3{margin:0 0 4px;font-size:12px;font-weight:700;color:var(--mut);text-transform:uppercase;letter-spacing:.05em}
.ob-ngtxt{color:var(--red)}
button.ob-cell{width:100%;text-align:left;font:inherit;cursor:pointer;border-top:0;border-right:0;border-bottom:0}
button.ob-cell:disabled{cursor:default}button.ob-cell:disabled:hover{filter:none}
.ob-cell.sel{box-shadow:0 0 0 2px var(--ink);filter:none}
.ob-mon .ob-matrix td{min-width:0}

/* Cuti & izin */
.ob-izinlist{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr))}
.fd-chip.ob-izin-cuti{background:var(--it);color:var(--ind)}.fd-chip.ob-izin-sakit{background:var(--rt);color:var(--red)}
.fd-chip.ob-izin-izin{background:var(--at);color:var(--amb)}.fd-chip.ob-izin-libur{background:var(--ph);color:var(--mut)}
.fd-chip.ob-lembur{background:#1E1B4B;color:#E0E7FF}
.ob-cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px}
.ob-cal>div{min-height:64px;border:1px solid var(--ln);border-radius:10px;padding:5px 6px;font-size:11.5px;background:var(--sf);overflow:hidden}
.ob-cal>div.luar{opacity:.35}.ob-cal>div.libur{background:#FEF2F2;border-color:#FECACA}.ob-cal>div.hari-ini{outline:2px solid var(--pri)}
.ob-cal>div b{display:block;font-size:12.5px}.ob-cal>div span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;border-radius:4px;padding:0 4px;margin-top:2px}
@media(max-width:640px){.ob-cal{gap:3px}.ob-cal>div{min-height:50px;padding:3px 4px;font-size:10px;border-radius:8px}.ob-cal>div b{font-size:11.5px}.ob-cal>div span{padding:0 2px}.ob-cal-h{gap:3px;font-size:10.5px}}
.ob-cal-h{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;font-size:11.5px;color:var(--mut);font-weight:600;text-align:center}

/* Penempatan */
.ob-place th,.ob-place td{text-align:center;padding:8px 6px}.ob-place tbody th,.ob-place tfoot th{text-align:left;white-space:nowrap;font-weight:600;color:var(--ink);font-size:13.5px}
.ob-place thead th{font-size:12px}.ob-place tbody tr:hover{background:var(--bg)}
.ob-ps{display:inline-flex;gap:4px}.ob-ps label{position:relative;cursor:pointer}
.ob-ps input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
.ob-ps span{display:grid;place-items:center;width:28px;height:28px;border-radius:8px;border:1.5px solid var(--ln);font-size:12px;font-weight:700;color:var(--mut);background:var(--sf);transition:.12s}
.ob-ps input:checked+span{background:var(--sh);border-color:var(--sh);color:#fff}
.ob-ps input:focus-visible+span{outline:2px solid var(--pri);outline-offset:1px}
.ob-shtxt{color:var(--sh);font-weight:700;white-space:nowrap}.ob-place tfoot .ob-shtxt{display:inline-block;margin:0 4px}

/* Master KPI */
.ob-shiftset{display:flex;flex-direction:column;gap:10px;padding:14px;border-radius:14px;background:var(--sht)}.ob-shiftset>b{color:var(--sh)}
.ob-bobot{padding:10px 0;border-top:1px solid var(--ln)}.ob-bobot input{width:92px;flex:none;text-align:center}
.ob-g2>.ob-shiftset .ob-g2{grid-template-columns:1fr 1fr}
@media(max-width:600px){.ob-g2:has(>.ob-shiftset){grid-template-columns:1fr}}

/* Cetak */
@media print{
  .sidebar,.mobile-toggle,.overlay,.ob-noprint,.fd-ok,.fd-ng{display:none!important}
  main{padding:0!important}.lg\:ml-64{margin-left:0!important}html{zoom:1!important}
  .fd-sec,.ob-ind,.ob-tile{break-inside:avoid;box-shadow:none}
  *{-webkit-print-color-adjust:exact;print-color-adjust:exact}
}
</style>
