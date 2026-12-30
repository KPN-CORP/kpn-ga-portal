{{-- Dipakai bersama halaman OCR driver (Log Perjalanan & BBM): kirim foto, tunggu hasil, beri kabar ke driver.
     window.OcrFoto.hint(anchor, teks, tone, {putar, ulang})  -> pesan di bawah kolom
     window.OcrFoto.run(anchor, file, kind, dataTambahan, saatTerkirim(id)) -> {status: done|failed|timeout|batal, result, id, pesan}
     window.OcrFoto.alasan(hasil, kind)                       -> alasan + saran bila foto tidak terbaca --}}
<style>
    .ocr-hint { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 8px; }
    .ocr-hint:empty { display: none; }
    .ocr-putar { width: 14px; height: 14px; flex: none; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: ocr-putar .8s linear infinite; }
    .ocr-ulang { min-height: 36px; padding: 4px 12px; border: 1px solid currentColor; border-radius: 8px; background: #fff; font-weight: 600; }
    @keyframes ocr-putar { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .ocr-putar { animation-duration: 3s; } }
</style>
<script>
window.OcrFoto = (function () {
    var URL_STORE = @json(route('drms.ocr_jobs.store'));
    var URL_SHOW  = @json(route('drms.ocr_jobs.show', ['id' => '__ID__']));
    var BATAS_MS  = 120000;   // lewat ini berhenti menunggu
    var LAMA_MS   = 10000;    // lewat ini driver dipersilakan mengisi manual sambil menunggu
    var giliran   = {};       // foto terbaru per kolom; hasil foto lama diabaikan

    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
    function kunci(a) { return a ? (a.id || a.name || 'x') : 'x'; }
    function csrf() { var t = document.querySelector('input[name="_token"]'); return t ? t.value : ''; }

    function hint(anchor, text, tone, opsi) {
        if (!anchor) return;
        opsi = opsi || {};
        var key = 'ocr-hint-' + kunci(anchor);
        var p = document.querySelector('[data-ocr-hint="' + key + '"]');
        if (!p) {
            p = document.createElement('div');
            p.setAttribute('data-ocr-hint', key);
            p.setAttribute('role', 'status');
            anchor.insertAdjacentElement('afterend', p);
        }
        p.className = 'ocr-hint text-xs mt-1 font-medium ' + (tone === 'warn' ? 'text-amber-700' : (tone === 'bad' ? 'text-red-600' : 'text-blue-700'));
        var t = p.querySelector('.ocr-teks');
        if (opsi.putar && t && p.querySelector('.ocr-putar')) { if (t.textContent !== text) t.textContent = text; return; }
        p.textContent = '';
        if (!text) return;
        if (opsi.putar) { var s = document.createElement('span'); s.className = 'ocr-putar'; s.setAttribute('aria-hidden', 'true'); p.appendChild(s); }
        t = document.createElement('span'); t.className = 'ocr-teks'; t.style.flex = '1 1 0'; t.style.minWidth = 'min(180px, 100%)'; t.textContent = text; p.appendChild(t);
        if (opsi.ulang) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'ocr-ulang'; b.textContent = 'Coba baca lagi';
            b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); opsi.ulang(); });
            p.appendChild(b);
        }
    }

    // Kecilkan foto sebelum dikirim supaya cepat di jaringan seluler. 2000 px (sama dengan Ocr_JobController):
    // di 1280 px angka ODO yang kecil sering tidak terbaca
    function shrink(file) {
        return new Promise(function (resolve) {
            var url = URL.createObjectURL(file), img = new Image();
            img.onload = function () {
                try {
                    var w = img.naturalWidth, h = img.naturalHeight, s = Math.min(1, 2000 / Math.max(w, h));
                    var c = document.createElement('canvas');
                    c.width = Math.round(w * s); c.height = Math.round(h * s);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    c.toBlob(function (b) { URL.revokeObjectURL(url); resolve(b || file); }, 'image/jpeg', 0.8);
                } catch (e) { URL.revokeObjectURL(url); resolve(file); }
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }

    function pesanHttp(kode) {
        if (kode === 401 || kode === 419) return 'Sesi login habis. Muat ulang halaman, lalu login lagi.';
        if (kode === 413 || kode === 422) return 'Foto tidak bisa diproses (harus gambar, maksimal 10 MB).';
        return 'Server sedang bermasalah, foto belum bisa dibaca.';
    }

    async function run(anchor, file, kind, data, saatTerkirim) {
        var k = kunci(anchor), no = giliran[k] = (giliran[k] || 0) + 1;
        var batal = function () { return giliran[k] !== no; };
        var mulai = Date.now();
        if (saatTerkirim) saatTerkirim('');      // foto baru: lupakan id foto sebelumnya
        hint(anchor, 'Mengirim foto…', '', { putar: true });

        var r;
        try {
            var fd = new FormData();
            fd.append('image', await shrink(file), 'ocr.jpg');
            fd.append('kind', kind);
            Object.keys(data || {}).forEach(function (n) { if (data[n]) fd.append(n, data[n]); });
            r = await fetch(URL_STORE, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }, body: fd });
            if (batal()) return { status: 'batal' };
            if (!r.ok) return { status: 'failed', pesan: pesanHttp(r.status) };
            var id = (await r.json()).id;
            if (saatTerkirim) saatTerkirim(id);   // dicatat sekarang: driver bisa submit sebelum hasil baca selesai
        } catch (e) {
            return batal() ? { status: 'batal' } : { status: 'failed', pesan: 'Foto gagal terkirim. Periksa koneksi internet.' };
        }

        var putus = 0;
        while (Date.now() - mulai < BATAS_MS) {
            var lewat = Date.now() - mulai;
            await sleep(lewat < 12000 ? 1000 : (lewat < 40000 ? 2000 : 4000));
            if (batal()) return { status: 'batal' };
            var s;
            try {
                r = await fetch(URL_SHOW.replace('__ID__', id), { headers: { 'Accept': 'application/json' } });
                if (r.status === 401 || r.status === 419) return { status: 'failed', id: id, pesan: pesanHttp(r.status) };
                if (!r.ok) throw new Error(r.status);
                s = await r.json();
                putus = 0;
            } catch (e) {                       // sinyal putus sebentar: tetap menunggu
                if (++putus >= 8) return { status: 'failed', id: id, pesan: 'Koneksi internet terputus.' };
                continue;
            }
            if (batal()) return { status: 'batal' };
            if (s.status === 'done' || s.status === 'failed') { s.id = id; return s; }

            lewat = Date.now() - mulai;
            hint(anchor, lewat > LAMA_MS
                ? 'Masih diproses (' + Math.round(lewat / 1000) + ' detik). Silakan isi manual dulu, hasil foto akan dicocokkan.'
                : (s.status === 'pending' ? 'Foto terkirim, menunggu giliran dibaca…' : 'Sedang membaca foto…'), '', { putar: true });
        }
        return { status: 'timeout', id: id };
    }

    function alasan(s, kind) {
        if (s.pesan) return s.pesan + ' Anda juga bisa mengisi manual.';
        if (s.status === 'timeout') return 'Foto belum selesai dibaca. Coba lagi atau isi manual.';
        if (s.status === 'failed') return 'Foto gagal diproses. Coba lagi atau isi manual.';
        // Worker mengenali foto yang salah (struk di kolom odometer, hanya jarum tanpa angka ODO, dll.)
        if (s.result && s.result.peringatan) return s.result.peringatan + ' Atau isi manual.';
        var teks = (s.result && s.result.raw) || [];
        if (teks.length < 3) return 'Hampir tidak ada tulisan yang terbaca. Foto mungkin buram, gelap, atau terlalu jauh. Foto ulang atau isi manual.';
        return kind === 'odometer'
            ? 'Angka km tidak ditemukan. Pastikan angka ODO terlihat jelas dan tidak silau. Foto ulang atau isi manual.'
            : 'Jumlah dan total harga tidak ditemukan. Pastikan seluruh struk masuk di foto. Foto ulang atau isi manual.';
    }

    return { hint: hint, run: run, alasan: alasan };
})();
</script>
