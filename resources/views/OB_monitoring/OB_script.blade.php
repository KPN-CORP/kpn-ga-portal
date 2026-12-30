{{-- Script Monitoring OB (dulu public/OB_assets/OB_script.js). Disisipkan langsung lewat layout supaya ikut ter-deploy bersama view. --}}
<script>
@verbatim
(function () {
    const csrf = document.querySelector('meta[name=csrf-token]').content;

    // ---- Konfirmasi & cegah kirim dobel ----
    document.addEventListener('submit', function (e) {
        const pesan = (e.submitter && e.submitter.dataset.tanya) || e.target.dataset.tanya;
        if (pesan && !confirm(pesan)) { e.preventDefault(); return; }
        if (document.querySelector('.foto.muat')) { e.preventDefault(); alert('Tunggu sampai foto selesai diunggah.'); return; }
        setTimeout(() => e.target.querySelectorAll('button').forEach(b => { b.disabled = true; }), 0);
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('button[disabled]').forEach(b => { b.disabled = false; }));

    // ---- Tab yang bisa digeser (HP): tab aktif digeser ke tengah supaya terlihat ----
    document.querySelectorAll('.fd-seg').forEach(seg => {
        const on = seg.querySelector('.on');
        if (on && seg.scrollWidth > seg.clientWidth) seg.scrollLeft += on.getBoundingClientRect().left - seg.getBoundingClientRect().left - (seg.clientWidth - on.offsetWidth) / 2;
    });

    // ---- Laporan shift: saklar, alasan, ringkasan sebelum kirim ----
    const formShift = document.getElementById('OB_form_shift');
    if (formShift) {
        const saklar = [...formShift.querySelectorAll('[data-saklar]')];
        const segarkan = () => {
            saklar.forEach(s => {
                const a = document.getElementById('alasan-' + s.dataset.saklar);
                a.hidden = s.checked;
                a.querySelector('select').required = !s.checked;
            });
            const n = saklar.filter(s => s.checked).length;
            document.getElementById('OB_jumlah').textContent = n + '/' + saklar.length;
            document.getElementById('OB_prog').style.width = (saklar.length ? n / saklar.length * 100 : 0) + '%';
        };
        formShift.addEventListener('change', segarkan);
        document.getElementById('OB_semua').addEventListener('click', () => { saklar.forEach(s => { s.checked = true; }); segarkan(); });
        segarkan();

        const dlg = document.getElementById('OB_dlg');
        document.getElementById('OB_kirim').addEventListener('click', () => {
            if (!formShift.reportValidity()) return;
            const lewat = saklar.filter(s => !s.checked);
            document.getElementById('OB_d_ok').textContent = saklar.length - lewat.length;
            document.getElementById('OB_d_ng').textContent = lewat.length;
            const ul = document.getElementById('OB_d_list');
            ul.replaceChildren(...lewat.map(s => {
                const li = document.createElement('li');
                li.textContent = s.dataset.nama + ' - ' + document.querySelector('#alasan-' + s.dataset.saklar + ' select').value;
                return li;
            }));
            if (dlg.showModal) dlg.showModal();
            else if (confirm('Kirim laporan ' + formShift.dataset.lantai + ' shift ' + formShift.dataset.shift + '?')) formShift.submit();
        });
        document.getElementById('OB_batal').addEventListener('click', () => dlg.close());
        document.getElementById('OB_ya').addEventListener('click', e => { e.target.disabled = true; formShift.submit(); });
    }

    // ---- Setting Kerjaan: dialog Atur OB ----
    const atur = document.getElementById('OB_atur');
    if (atur) {
        document.querySelectorAll('[data-atur-ob]').forEach(b => b.addEventListener('click', () => {
            const ids = JSON.parse(b.dataset.petugas);
            atur.querySelector('form').action = b.dataset.aturOb;
            document.getElementById('OB_atur_nama').textContent = b.dataset.nama;
            atur.querySelectorAll('input[type=checkbox]').forEach(c => {
                c.checked = ids.includes(Number(c.value));
                const l = c.closest('label'); // akun yang aksesnya dicabut hanya tampil di kerjaan yang masih memakainya
                l.hidden = 'lama' in l.dataset && !c.checked;
            });
            atur.showModal();
        }));
        atur.querySelector('[data-tutup]').addEventListener('click', () => atur.close());
    }

    // ---- Laporan Sabtu ----
    const sabtu = document.getElementById('OB_sabtu');
    if (!sabtu) return;
    const daftar = document.getElementById('OB_daftar');

    async function kirim(url, metode, body) {
        const r = await fetch(url, { method: metode, body, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) {
            throw new Error(j.errors ? Object.values(j.errors)[0][0]
                : r.status === 419 ? 'Sesi habis. Muat ulang halaman lalu login lagi.'
                : r.status === 413 ? 'Foto terlalu besar.' : 'Gagal tersambung ke server. Coba lagi.');
        }
        return j;
    }

    // Kecilkan foto di HP dulu; server mengompres lagi. Bila browser tidak bisa, kirim file asli.
    async function kecilkan(file) {
        try {
            const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const s = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
            const c = document.createElement('canvas');
            c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
            const x = c.getContext('2d');
            x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
            x.drawImage(bmp, 0, 0, c.width, c.height);
            const blob = await new Promise(ok => c.toBlob(ok, 'image/jpeg', 0.8));
            return blob || file;
        } catch (e) { return file; }
    }

    async function simpanFoto(kotak, file) {
        kotak.classList.add('muat');
        try {
            const fd = new FormData();
            fd.append('slot', kotak.dataset.slot);
            if (kotak.dataset.pekerjaan) fd.append('pekerjaan', kotak.dataset.pekerjaan);
            if (file) fd.append('foto', await kecilkan(file), 'foto.jpg');
            const j = await kirim(sabtu.dataset.foto, 'POST', fd);
            const img = kotak.querySelector('img');
            img.hidden = !j.url;
            if (j.url) img.src = j.url; else img.removeAttribute('src');
            kotak.querySelector('.x').hidden = !j.url;
        } catch (e) { alert(e.message); }
        kotak.querySelector('input').value = '';
        kotak.classList.remove('muat');
    }

    const nomori = () => daftar.querySelectorAll('[data-nomor]').forEach((n, i) => { n.textContent = i + 1; });
    const khusus = el => { el.closest('[data-baris]').querySelector('[data-khusus]').hidden = !el.value; };

    let berubah = false;
    sabtu.addEventListener('input', () => { berubah = true; });
    sabtu.addEventListener('submit', () => { berubah = false; });
    window.addEventListener('beforeunload', e => { if (berubah) e.preventDefault(); });

    sabtu.addEventListener('change', e => {
        const t = e.target;
        if (t.type === 'file' && t.files[0]) simpanFoto(t.closest('.foto'), t.files[0]);
        if (t.matches('[data-jenis]')) khusus(t);
        if (t.matches('[data-nama]')) { // nama dari master: jenis khususnya ikut terpilih
            const o = [...document.querySelectorAll('#OB_saran option')].find(o => o.value === t.value);
            const j = t.closest('[data-baris]').querySelector('[data-jenis]');
            if (o && o.dataset.jenis && !j.value) { j.value = o.dataset.jenis; khusus(j); }
        }
    });

    sabtu.addEventListener('click', async e => {
        const x = e.target.closest('.x');
        if (x) {
            e.preventDefault();
            if (confirm('Hapus foto ini?')) simpanFoto(x.closest('.foto'), null);
            return;
        }
        const h = e.target.closest('[data-hapus]');
        if (h) {
            if (!confirm('Hapus pekerjaan ini beserta fotonya?')) return;
            h.disabled = true;
            try { await kirim(h.dataset.hapus, 'DELETE'); h.closest('[data-baris]').remove(); nomori(); }
            catch (err) { alert(err.message); h.disabled = false; }
            return;
        }
        const t = e.target.closest('#OB_tambah');
        if (t) {
            t.disabled = true;
            try {
                daftar.insertAdjacentHTML('beforeend', (await kirim(sabtu.dataset.tambah, 'POST')).html);
                nomori();
                daftar.lastElementChild.querySelector('[data-nama]').focus();
            } catch (err) { alert(err.message); }
            t.disabled = false;
        }
    });
    nomori();
})();
@endverbatim
</script>
