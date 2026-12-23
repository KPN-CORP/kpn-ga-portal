{{--
    Kunci tombol submit setelah form dikirim, supaya klik ganda tidak membuat data dobel.
    Pakai: @include('hsrm.partials.submit-once', ['formId' => 'certificate-form'])
    Diletakkan SETELAH script halaman, supaya validasi halaman (preventDefault) jalan duluan.
--}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById(@js($formId));
        if (!form) return;
        const buttons = () => form.querySelectorAll('button[type="submit"]');

        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented) return;          // validasi halaman menolak
            if (form.dataset.submitting === '1') {   // kiriman kedua
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            buttons().forEach(function (b) {
                b.dataset.label = b.innerHTML;
                b.disabled = true;
                b.classList.add('opacity-60', 'cursor-not-allowed');
                b.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
            });
        });

        // Kembali lewat tombol Back browser: aktifkan lagi tombolnya.
        window.addEventListener('pageshow', function () {
            form.dataset.submitting = '';
            buttons().forEach(function (b) {
                b.disabled = false;
                b.classList.remove('opacity-60', 'cursor-not-allowed');
                if (b.dataset.label) b.innerHTML = b.dataset.label;
            });
        });
    });
</script>
