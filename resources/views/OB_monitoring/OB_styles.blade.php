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
</style>
