{{-- Gaya utama = standar Founddesk (.fd). Di sini hanya komponen kartu nama. --}}
@include('founddesk.founddesk_styles')
<style>
@foreach(array_keys(\App\Support\KN\KN_Desain::FONT) as $font) @continue($font === 'helvetica') @foreach([400, 700] as $tebal)
@@font-face{font-family:"kn_{{ $font }}";font-weight:{{ $tebal }};ascent-override:90%;descent-override:21%;line-gap-override:0%;src:url("{{ route('KN_berkas.font', [$font, $tebal], false) }}")}
@endforeach @endforeach
.fd [hidden]{display:none!important}
.fd-l:has(>.fd-in){margin-bottom:0}.fd-l>.fd-in{margin-top:6px;font-weight:400}
.fd-sec h2{margin:0;font-size:16px;font-weight:700}
.fd-chip.kn-abu{background:var(--ph);color:var(--mut)}
@media(min-width:768px){.fd-btn.block{width:auto;min-width:170px;justify-self:start;align-self:flex-start}}
.kn-stack{display:grid;gap:14px;grid-template-columns:minmax(0,1fr)}
.kn-row{display:flex;flex-wrap:wrap;align-items:center;gap:10px}.kn-grow{flex:1;min-width:0;overflow-wrap:anywhere}
.kn-g2{display:grid;gap:12px;grid-template-columns:repeat(2,minmax(0,1fr))}
.kn-item{display:flex;flex-wrap:wrap;gap:10px;align-items:center;padding:12px 0;border-top:1px solid var(--ln);font-size:14px;color:var(--ink);text-decoration:none}.kn-item:first-of-type{border-top:0}
a.kn-item:hover b{color:var(--pri)}
.kn-sisi{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr))}.kn-sisi figure{margin:0}.kn-sisi figcaption{margin-top:6px;font-size:12.5px;color:var(--mut)}
/* Kartu: huruf memakai cqw supaya ukurannya selalu sebanding dengan lebar kartu, sama dengan PDF */
.kn-kartu{position:relative;width:100%;container-type:inline-size;background:#fff center/100% 100% no-repeat;box-shadow:0 0 0 1px var(--ln),0 4px 14px rgba(14,27,24,.08);overflow:hidden;font-family:Arial,Helvetica,"Liberation Sans",sans-serif;font-variant-numeric:normal}
.kn-f{position:absolute;font-kerning:none;font-variant-ligatures:none;line-height:1.15;white-space:nowrap}.kn-f>span{display:inline-block;white-space:nowrap}
.kn-f img{display:block;width:100%;height:auto;max-height:var(--sisa);object-fit:contain;object-position:left top}
.kn-f.kosong{box-sizing:border-box;max-height:var(--sisa);display:grid;place-items:center;aspect-ratio:1;border:1px dashed #64748b;background:rgba(255,255,255,.8);color:#334155;font-size:3.4cqw;white-space:normal;text-align:center}
.kn-edit .kn-f{cursor:move;touch-action:none;outline:1px dashed rgba(11,107,87,.55);outline-offset:1px;user-select:none}.kn-edit .kn-f.on{outline:2px solid var(--pri)}
.kn-tarik{position:absolute;width:14px;height:14px;background:#fff;border:2px solid var(--pri);touch-action:none;z-index:2}.kn-tarik:after{content:"";position:absolute;inset:-9px}
.kn-tarik.sudut{right:-1px;bottom:-1px;border-radius:50%;cursor:nwse-resize}.kn-tarik.sisi{right:-1px;top:-1px;width:9px;border-radius:3px;cursor:ew-resize}.kn-tarik.sisi:after{inset:-7px -7px 0}
.kn-contoh{display:grid;grid-template-columns:1fr 1fr;gap:8px}.kn-contoh img{width:100%;aspect-ratio:90/55;object-fit:contain;background:var(--bg);border-radius:8px;border:1px solid var(--ln)}
.kn-drafs{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr))}
.kn-bagi{display:grid;gap:20px;grid-template-columns:minmax(0,1fr);align-items:start}@media(min-width:1024px){.kn-bagi{grid-template-columns:minmax(0,1fr) 380px}.kn-bagi.isi{grid-template-columns:380px minmax(0,1fr)}.kn-tempel{position:sticky;top:12px}}
.kn-fl{display:flex;flex-direction:column;gap:6px}.kn-fl button{display:flex;align-items:center;gap:8px;text-align:left;border:1px solid var(--ln);background:var(--sf);border-radius:10px;padding:9px 12px;font-size:14px;cursor:pointer}.kn-fl button.on{border-color:var(--pri);background:var(--pt)}.kn-fl small{margin-left:auto;color:var(--mut)}
.kn-cek{display:flex;gap:9px;align-items:center;font-size:14px;cursor:pointer}.kn-cek input{width:18px;height:18px;accent-color:var(--pri);flex:none}
.kn-langkah{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(min(100%,230px),1fr));list-style:none;margin:0;padding:0;counter-reset:n}
.kn-langkah li{counter-increment:n;border:1px solid var(--ln);border-radius:14px;padding:14px;font-size:14px}.kn-langkah li:before{content:counter(n);display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:var(--pri);color:#fff;font-weight:700;font-size:13px;margin-bottom:8px}.kn-langkah b{display:block;margin-bottom:3px}
input[type=file].fd-in{padding:11px 12px;font-size:13px}
</style>
