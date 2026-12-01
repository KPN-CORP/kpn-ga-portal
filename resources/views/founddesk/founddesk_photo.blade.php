<script>
/* Foto: dipilih dari kamera/galeri, dikompres otomatis di browser (maks 1600px, JPEG) sebelum diunggah. */
(function () {
    async function compress(file, max = 1600, quality = 0.8) {
        if (!file || !file.type.startsWith('image/')) return file;
        try {
            const bmp = await createImageBitmap(file);
            const k = Math.min(1, max / Math.max(bmp.width, bmp.height));
            const c = document.createElement('canvas');
            c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
            c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
            const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', quality));
            if (!blob || blob.size >= file.size) return file;
            return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
        } catch (e) { return file; }
    }
    window.fdPhoto = function (box) {
        const input = box.querySelector('input[type=file]'), lbl = box.querySelector('.lbl');
        const idle = lbl.innerHTML;
        box.addEventListener('click', e => { if (e.target !== input) input.click(); });
        box.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
        input.addEventListener('change', async () => {
            const f = input.files[0];
            if (!f) { box.classList.remove('ok'); lbl.innerHTML = idle; return; }
            lbl.textContent = 'Memproses foto…';
            const out = await compress(f);
            if (out !== f) { const dt = new DataTransfer(); dt.items.add(out); input.files = dt.files; }
            box.classList.add('ok'); box.classList.remove('bad');
            const err = box.parentElement.querySelector('.fd-err.js'); if (err) err.remove();
            lbl.innerHTML = '<img alt="Pratinjau foto" src="' + URL.createObjectURL(out) + '"><span><i class="fas fa-check"></i> Foto terpilih, dikompres otomatis (' + Math.max(1, Math.round(out.size / 1024)) + ' KB)</span>';
            box.dispatchEvent(new CustomEvent('fd:photo', { bubbles: true }));
        });
    };
    window.fdErr = function (el, msg) {
        el.classList.add('bad');
        const old = el.parentElement.querySelector('.fd-err.js'); if (old) old.remove();
        const d = document.createElement('div'); d.className = 'fd-err js'; d.textContent = msg; el.insertAdjacentElement('afterend', d);
    };
    window.fdClear = function (form) { form.querySelectorAll('.fd-err.js').forEach(e => e.remove()); form.querySelectorAll('.bad').forEach(e => e.classList.remove('bad')); };
    document.querySelectorAll('.fd-up').forEach(window.fdPhoto);
})();
</script>
