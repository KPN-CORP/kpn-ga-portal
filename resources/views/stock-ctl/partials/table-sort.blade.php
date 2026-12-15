{{-- Urutkan tabel dengan klik judul kolom: naik -> turun -> urutan asli.
     Tabel data-server (berpaginasi) diurutkan di database lewat ?sort=&dir=.
     Tabel ber-atribut data-no-sort dilewati, data-angka="id" untuk format 1.234,50 --}}
<style>
    th[aria-sort]::after { content: '↑'; margin-left: .25rem; font-size: .85em; opacity: .5; }
    th[aria-sort="descending"]::after { content: '↓'; }
</style>
<script>
(function () {
    const BULAN = { jan:0, feb:1, mar:2, apr:3, may:4, mei:4, jun:5, jul:6, aug:7, agu:7, sep:8, oct:9, okt:9, nov:10, dec:11, des:11 };
    const KOSONG = ['', '-', '—', 'harga belum ada'];
    const LEWATI = ['', 'aksi', 'foto'];
    const collator = new Intl.Collator('id', { numeric: true, sensitivity: 'base' });

    function tanggal(s) {
        let m = s.match(/^(\d{1,2}) ([A-Za-z]{3})[a-z]* (\d{4})(?:,? (\d{2})[:.](\d{2}))?/);
        if (m && m[2].toLowerCase() in BULAN) {
            return Date.UTC(+m[3], BULAN[m[2].toLowerCase()], +m[1], +(m[4] || 0), +(m[5] || 0));
        }
        m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:,? (\d{2})[:.](\d{2}))?/);
        return m ? Date.UTC(+m[3], m[2] - 1, +m[1], +(m[4] || 0), +(m[5] || 0)) : null;
    }

    function angka(s, formatId) {
        const m = s.match(/^(?:Rp\s*|#)?([+-]?\d[\d.,]*)(?:\s+\D{1,20})?$/);
        if (!m) return null;
        let n = m[1];
        const titik = n.lastIndexOf('.'), koma = n.lastIndexOf(',');
        let desimal;
        if (formatId) desimal = ',';
        else if (titik >= 0 && koma >= 0) desimal = titik > koma ? '.' : ',';
        else if (/^[+-]?\d{1,3}([.,]\d{3})+$/.test(n)) desimal = '';
        else desimal = koma >= 0 ? ',' : '.';
        n = [...n].filter(c => (c !== '.' && c !== ',') || c === desimal).join('').replace(',', '.');
        const v = Number(n);
        return Number.isNaN(v) ? null : v;
    }

    // Mengembalikan salinan items yang sudah diurutkan. Nilai kosong selalu di bawah.
    function urutkan(items, ambil, arah, formatId) {
        const baris = items.map((item, i) => {
            const teks = String(ambil(item) ?? '').replace(/\s+/g, ' ').trim();
            return { item, i, teks, kosong: KOSONG.includes(teks.toLowerCase()) };
        });
        const isi = baris.filter(b => !b.kosong);
        let kunci = null;
        for (const baca of [tanggal, s => angka(s, formatId)]) {
            const hasil = isi.map(b => baca(b.teks));
            if (hasil.every(v => v !== null)) { kunci = hasil; break; }
        }
        isi.forEach((b, i) => b.k = kunci ? kunci[i] : b.teks);
        baris.sort((a, b) => {
            if (a.kosong || b.kosong) return (a.kosong - b.kosong) || (a.i - b.i);
            const d = kunci ? a.k - b.k : collator.compare(a.k, b.k);
            return (d * arah) || (a.i - b.i);
        });
        return baris.map(b => b.item);
    }

    // naik -> turun -> tidak diurutkan
    function berikutnya(u, col) {
        if (!u || u.col !== col) return { col, arah: 1 };
        return u.arah === 1 ? { col, arah: -1 } : null;
    }

    window.tableSort = { urutkan, berikutnya };

    const aktif = new WeakMap();   // table -> { col, arah }
    const asli = new WeakMap();    // tr -> nomor urutan asli
    const pantau = new WeakSet();
    let nomor = 0;

    function judulBisaDiklik(target) {
        const th = target.closest && target.closest('thead th');
        if (!th || th.closest('table').hasAttribute('data-no-sort')) return null;
        if (th.closest('table').hasAttribute('data-server')) return th.dataset.sort ? th : null;
        return LEWATI.includes(th.textContent.trim().toLowerCase()) ? null : th;
    }

    function isiSel(tr, col) {
        const td = tr.cells[col];
        if (!td) return '';
        const input = td.querySelector('input:not([type=hidden]), select');
        if (input && input.offsetParent !== null) return input.value;
        return td.innerText ?? td.textContent;
    }

    function terapkan(table) {
        const u = aktif.get(table);
        const body = table.tBodies[0];
        // lewati baris "belum ada data" (satu sel ber-colspan)
        const rows = [...body.rows].filter(tr => !(tr.cells.length === 1 && tr.cells[0].colSpan > 1));
        rows.forEach(tr => { if (!asli.has(tr)) asli.set(tr, ++nomor); });

        let hasil;
        if (u) {
            hasil = urutkan(rows, tr => isiSel(tr, u.col), u.arah, table.dataset.angka === 'id');
        } else {
            const judul = table.tHead.rows[0].cells[0].textContent.trim().toLowerCase();
            hasil = ['#', 'no', 'no.'].includes(judul) && rows.every(tr => /^\d+$/.test(tr.cells[0].textContent.trim()))
                ? urutkan(rows, tr => tr.cells[0].textContent, 1)
                : [...rows].sort((a, b) => asli.get(a) - asli.get(b));
        }
        if (hasil.some((tr, i) => tr !== rows[i])) hasil.forEach(tr => body.appendChild(tr));
    }

    function urutkanDiServer(th) {
        const url = new URL(location.href);
        const p = url.searchParams;
        const kini = p.get('sort') === th.dataset.sort ? { col: 0, arah: p.get('dir') === 'desc' ? -1 : 1 } : null;
        const u = berikutnya(kini, 0);
        if (u) {
            p.set('sort', th.dataset.sort);
            p.set('dir', u.arah === 1 ? 'asc' : 'desc');
        } else {
            p.delete('sort');
            p.delete('dir');
        }
        p.delete('page'); // kembali ke halaman 1
        location.assign(url);
    }

    // panah pada kolom yang sedang diurutkan di server
    function tandaiServer() {
        const p = new URLSearchParams(location.search);
        document.querySelectorAll('table[data-server] th[data-sort]').forEach(th => {
            if (th.dataset.sort === p.get('sort')) {
                th.setAttribute('aria-sort', p.get('dir') === 'desc' ? 'descending' : 'ascending');
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tandaiServer);
    else tandaiServer();

    function klik(th) {
        const table = th.closest('table');
        if (table.hasAttribute('data-server')) return urutkanDiServer(th);
        if (!table.tBodies[0]) return;

        // simpan urutan asli sebelum pertama kali diubah
        [...table.tBodies[0].rows].forEach(tr => { if (!asli.has(tr)) asli.set(tr, ++nomor); });

        const u = berikutnya(aktif.get(table), th.cellIndex);
        u ? aktif.set(table, u) : aktif.delete(table);

        [...th.parentElement.cells].forEach(c => c.removeAttribute('aria-sort'));
        if (u) th.setAttribute('aria-sort', u.arah === 1 ? 'ascending' : 'descending');
        terapkan(table);

        // tabel yang isinya dirender ulang (Alpine) diurutkan kembali otomatis
        if (!pantau.has(table)) {
            pantau.add(table);
            const opsi = { childList: true, subtree: true, characterData: true };
            const obs = new MutationObserver(() => {
                if (!aktif.has(table)) return;
                terapkan(table);
                obs.takeRecords();
            });
            obs.observe(table.tBodies[0], opsi);
        }
    }

    document.addEventListener('click', e => {
        const th = judulBisaDiklik(e.target);
        if (th) klik(th);
    });
    document.addEventListener('mouseover', e => {
        const th = judulBisaDiklik(e.target);
        if (th) { th.style.cursor = 'pointer'; th.style.userSelect = 'none'; }
    });
})();
</script>
