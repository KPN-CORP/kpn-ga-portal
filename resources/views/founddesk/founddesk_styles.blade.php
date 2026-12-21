<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
<style>
.fd{--bg:#F2F5F4;--sf:#fff;--ink:#0E1B18;--mut:#5B6B66;--ln:#E1E8E5;--pri:#0B6B57;--onp:#fff;--pt:#DDF1EB;--amb:#9A4A06;--at:#FDEFD2;--red:#B42318;--rt:#FDE8E6;--ind:#3A4BA0;--it:#E7EAFA;--blu:#1D4ED8;--bt:#DBEAFE;--ph:#E6ECEA;
 font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--ink);font-variant-numeric:tabular-nums;display:flex;flex-direction:column;gap:16px}
.fd *{box-sizing:border-box}:where(.fd) button,.fd input,.fd select{font:inherit;color:inherit}
.fd :focus-visible{outline:2px solid var(--pri);outline-offset:2px}
.fd-hd{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.fd-hd h1{margin:0;flex:1;font-size:24px;font-weight:700;letter-spacing:-.02em;min-width:160px}
.fd-btn{min-height:40px;border-radius:12px;border:1px solid transparent;background:var(--pri);color:var(--onp);font-weight:600;font-size:14px;padding:0 16px;display:inline-flex;align-items:center;justify-content:center;gap:8px;cursor:pointer;text-decoration:none;white-space:nowrap}
.fd-btn.gh{background:transparent;color:var(--ink);border-color:var(--ln)}.fd-btn:hover{filter:brightness(.96)}.fd-btn.block{width:100%;min-height:46px}
.fd-strip{display:grid;grid-template-columns:repeat(3,1fr);background:var(--sf);border:1px solid var(--ln);border-radius:16px}
.fd-strip>div{padding:13px 16px;border-left:1px solid var(--ln)}.fd-strip>div:first-child{border:0}.fd-strip span{display:block;font-size:12px;color:var(--mut)}.fd-strip b{font-size:26px;font-weight:700;letter-spacing:-.02em}
.fd-srch{min-width:0;display:flex;align-items:center;gap:8px;background:var(--sf);border:1px solid var(--ln);border-radius:12px;padding:0 12px;min-height:46px;color:var(--mut);flex:1}.fd-srch input{border:0;outline:0;background:none;flex:1;min-width:0;min-height:44px;color:var(--ink)}
.fd-bar{display:flex;gap:8px;flex-wrap:wrap}
.fd-flt{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:16px;display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr))}
.fd-flt label{display:block;font-size:12.5px;font-weight:600;margin-bottom:5px}.fd-flt select,.fd-flt input{width:100%;min-height:42px;border:1px solid var(--ln);border-radius:10px;padding:0 10px;background:var(--sf)}
.fd-flt .act{grid-column:1/-1;display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap}
.fd-seg{display:flex;background:var(--ph);border-radius:12px;padding:3px;gap:2px;overflow-x:auto;max-width:100%;scrollbar-width:none}.fd-seg::-webkit-scrollbar{display:none}.fd-seg a{flex:1;white-space:nowrap;text-align:center;border-radius:9px;padding:8px 12px;font-size:13.5px;font-weight:500;color:var(--mut);text-decoration:none}.fd-seg a.on{background:var(--sf);color:var(--ink);font-weight:600}.fd-seg small{opacity:.7;margin-left:4px}
.fd-split{display:grid;grid-template-columns:minmax(0,1fr);gap:20px;align-items:start}
@media(min-width:1024px){.fd-split{grid-template-columns:minmax(0,1fr) 360px}}
@media(min-width:1280px){.fd-split{grid-template-columns:minmax(0,1fr) 440px}.fd-panel .fd-ph{height:210px}}
.fd-lst{background:var(--sf);border:1px solid var(--ln);border-radius:16px;overflow:hidden}
.fd-tbl{width:100%;border-collapse:collapse;font-size:13.5px}.fd-tbl th{text-align:left;font-weight:500;color:var(--mut);padding:11px 14px;font-size:12.5px}.fd-tbl td{padding:12px 14px;border-top:1px solid var(--ln);vertical-align:middle}.fd-tbl tbody tr{cursor:pointer}.fd-tbl tr.sel td{background:var(--pt)}
.fd-nm{display:flex;gap:11px;align-items:center}.fd-th{width:44px;height:44px;border-radius:10px;background:var(--ph);color:var(--mut);display:grid;place-items:center;flex:none;overflow:hidden}.fd-th img{width:100%;height:100%;object-fit:cover}
.fd-nm b{display:block;font-size:14.5px}.fd-mt{font-size:12.5px;color:var(--mut);margin:0}
.fd-it{display:flex;gap:12px;align-items:center;width:100%;border:0;border-top:1px solid var(--ln);background:none;text-align:left;padding:12px 14px;cursor:pointer}.fd-it:first-child{border-top:0}
.fd-chip{display:inline-block;padding:3px 10px;border-radius:99px;font-size:12px;font-weight:600;background:var(--pt);color:var(--pri);white-space:nowrap}
.fd-chip.diklaim,.fd-chip.w{background:var(--at);color:var(--amb)}.fd-chip.dikirim{background:var(--bt);color:var(--blu)}.fd-chip.diserahkan{background:var(--it);color:var(--ind)}.fd-chip.kadaluarsa{background:var(--rt);color:var(--red)}
.fd-empty{padding:28px;text-align:center;color:var(--mut);font-size:13.5px}
.fd-panel{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:16px;display:flex;flex-direction:column;gap:14px}
@media(min-width:1024px){.fd-panel{position:sticky;top:12px;max-height:calc(100vh - 40px);overflow:auto}}
@media(max-width:1023px){.fd-panel{position:fixed;left:0;right:0;bottom:0;max-height:88vh;overflow:auto;z-index:70;border-radius:22px 22px 0 0;max-height:88dvh;transform:translateY(105%);transition:transform .25s}.fd-panel.open{transform:none}}
.fd-ov{position:fixed;inset:0;background:rgba(8,16,14,.5);z-index:65;display:none}.fd-ov.open{display:block}
.fd-x{display:none;align-self:flex-end;border:1px solid var(--ln);background:var(--sf);border-radius:10px;width:36px;height:36px;cursor:pointer}@media(max-width:1023px){.fd-x{display:block}}
.fd-ph{height:170px;border-radius:14px;background:repeating-linear-gradient(135deg,var(--ph) 0 10px,transparent 10px 20px),var(--ph);display:grid;place-items:center;color:var(--mut);overflow:hidden;cursor:default}.fd-ph img{width:100%;height:100%;object-fit:cover;cursor:zoom-in}
.fd-tt{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}.fd-tt h2{margin:0;font-size:19px;letter-spacing:-.01em}
.fd-dl{margin:0;display:grid;grid-template-columns:auto 1fr;gap:9px 16px;font-size:13.5px}.fd-dl dt{color:var(--mut)}.fd-dl dd{margin:0;text-align:right}
.fd-panel h3{margin:2px 0 0;font-size:14px}
.fd-ps{display:flex;gap:8px}.fd-ps a{flex:1;height:72px;border-radius:12px;background:var(--ph);display:grid;place-items:center;font-size:12px;color:var(--mut);overflow:hidden;text-decoration:none}.fd-ps img{width:100%;height:100%;object-fit:cover}
.fd-tl{list-style:none;margin:0;padding:0}.fd-tl li{position:relative;padding:0 0 14px 22px;font-size:13.5px}.fd-tl li:before{content:"";position:absolute;left:3px;top:5px;width:9px;height:9px;border-radius:50%;background:var(--pri)}
.fd-tl li:after{content:"";position:absolute;left:7px;top:16px;bottom:-3px;width:1.5px;background:var(--ln)}.fd-tl li:last-child:after{display:none}.fd-tl li.bad:before{background:var(--red)}.fd-tl li.pend:before{background:transparent;border:2px solid var(--ln)}.fd-tl li.pend{color:var(--mut)}.fd-tl small{display:block;color:var(--mut);font-size:12px}
.fd-pg{padding:12px 14px;border-top:1px solid var(--ln)}
.fd-dsk{display:none}.fd-mob{display:block}@media(min-width:768px){.fd-dsk{display:block;overflow-x:auto}.fd-mob{display:none}}
/* HP: ukuran dirapatkan supaya setara modul lain (layout memakai zoom .8 seperti modul lain) */
@media(max-width:767px){.fd{gap:12px}.fd-hd h1{font-size:20px;min-width:0}.fd-btn{min-height:38px;font-size:13.5px;padding:0 14px}.fd-btn.block{min-height:42px}.fd-srch{min-height:40px}.fd-srch input{min-height:38px}.fd-flt{padding:12px;gap:10px}.fd-flt select,.fd-flt input{min-height:38px}.fd-in{min-height:40px;font-size:14px}textarea.fd-in{min-height:80px}.fd-foot .fd-btn{min-height:42px}.fd-strip b{font-size:22px}.fd-strip>div{padding:10px 12px}.fd-panel,.fd-sec{padding:14px}.fd-up{min-height:84px}}
@media(prefers-reduced-motion:reduce){.fd *{transition:none!important}}

.fd-btn.dng{background:var(--rt);color:var(--red)}.fd-btn.sd{background:var(--red);color:#fff}.fd-btn:disabled{opacity:.55;cursor:not-allowed}
.fd-wide{max-width:780px;display:flex;flex-direction:column;gap:16px}
.fd-fm{display:grid;gap:14px}@media(min-width:768px){.fd-fm{grid-template-columns:1fr 1fr}}.fd-fm .full{grid-column:1/-1}
.fd-l{display:block;font-size:13px;font-weight:600;margin-bottom:6px}.fd-l em{color:var(--red);font-style:normal}
.fd-in{width:100%;min-height:48px;border:1px solid var(--ln);background:var(--sf);color:var(--ink);border-radius:12px;padding:0 14px;font-size:14.5px}textarea.fd-in{padding:12px 14px;min-height:92px;display:block}
.fd-in:focus{border-color:var(--pri);outline:2px solid var(--pt)}.fd-in.bad{border-color:var(--red)}.fd-err{color:var(--red);font-size:12.5px;margin-top:5px}
.fd-up{border:1.5px dashed var(--mut);border-radius:14px;min-height:96px;display:flex;flex-direction:column;gap:6px;align-items:center;justify-content:center;font-size:13px;color:var(--mut);cursor:pointer;background:var(--sf);text-align:center;padding:10px;overflow:hidden}
.fd-up.ok{border:1.5px solid var(--pri);color:var(--pri);background:var(--pt)}.fd-up.bad{border-color:var(--red)}.fd-up img{max-height:150px;max-width:100%;border-radius:10px;object-fit:cover}.fd-up input[type=file]{display:none}
.fd-sec{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:16px;display:flex;flex-direction:column;gap:12px}
.fd-sec summary{font-weight:600;font-size:14px;cursor:pointer}
.fd-stp{display:flex;align-items:center;gap:10px;font-size:13px;color:var(--mut)}.fd-stp span{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;border:1.5px solid var(--ln);font-weight:700;font-size:12px}
.fd-stp span.on{background:var(--pri);color:var(--onp);border-color:var(--pri)}.fd-stp b{font-weight:600;color:var(--ink)}.fd-stp i{flex:1;height:1.5px;background:var(--ln);max-width:60px}
.fd-cal{background:var(--at);color:var(--amb);border-radius:12px;padding:12px 14px;font-size:13px;line-height:1.5}
.fd-ok{background:var(--pt);color:var(--pri);border-radius:12px;padding:12px 14px;font-size:13.5px}.fd-ng{background:var(--rt);color:var(--red);border-radius:12px;padding:12px 14px;font-size:13.5px}
.fd-foot{display:flex;gap:8px;flex-wrap:wrap}.fd-foot .fd-btn{min-height:48px;flex:1}@media(min-width:768px){.fd-foot{flex-direction:row-reverse;justify-content:flex-start}.fd-foot .fd-btn{flex:none;padding:0 26px}}
.fd-mask{position:fixed;inset:0;background:rgba(8,16,14,.55);display:none;align-items:flex-end;justify-content:center;z-index:90}.fd-mask.open{display:flex}
@media(min-width:768px){.fd-mask{align-items:center;padding:16px}}
.fd-sheet{background:var(--sf);border-radius:22px 22px 0 0;padding:20px 20px 28px;width:100%;max-width:440px;box-shadow:0 20px 50px rgba(0,0,0,.3)}@media(min-width:768px){.fd-sheet{border-radius:20px}}
.fd-sheet h3{font-size:17px;margin:0}
.fd-bar2{display:flex;height:8px;border-radius:9px;overflow:hidden;background:var(--ph);min-width:90px}.fd-bar2 i{background:var(--pri)}.fd-bar2 u{background:#D98A1E}
.fd-card{background:var(--sf);border:1px solid var(--ln);border-radius:16px;overflow:auto}.fd-card>h3{padding:14px 14px 0;margin:0;font-size:14px}
.fd-g3{display:grid;gap:12px;grid-template-columns:1fr}@media(min-width:768px){.fd-g3{grid-template-columns:repeat(3,1fr)}}
.fd-g2{display:grid;gap:16px;grid-template-columns:1fr}@media(min-width:1024px){.fd-g2{grid-template-columns:1fr 1fr}}
.fd-strip.n4{grid-template-columns:repeat(2,1fr)}@media(min-width:768px){.fd-strip.n4{grid-template-columns:repeat(4,1fr)}}
.fd-pics{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}.fd-pics figure{margin:0}.fd-pics img{width:100%;height:160px;object-fit:cover;border-radius:12px;background:var(--ph);cursor:zoom-in}.fd-pics figcaption{font-size:12px;color:var(--mut);margin-top:4px}
@media print{.fd-noprint,.sidebar{display:none!important}main{padding:0!important}.fd{gap:10px}}
</style>