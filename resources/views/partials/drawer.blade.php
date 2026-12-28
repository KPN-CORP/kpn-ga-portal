{{--
    Popup -> panel kanan (laptop/desktop) / lembar dari bawah (HP), seperti /drms/requests.
    Pakai: tambahkan kelas "pd" pada lapisan gelap popup dan "pd-box" pada kotaknya
    ("pd-wide" untuk panel yang lebih lebar). Cara buka/tutup popup tidak berubah
    (x-show, kelas hidden, is-open, dll.), partial ini hanya mengatur posisi.
    Klik di luar panel atau tombol Esc menekan tombol bertanda data-pd-close.
--}}
@once
<style>
    .pd{align-items:flex-end!important;justify-content:center!important;padding:0!important;margin:0!important}
    .pd .pd-box{width:100%!important;max-width:none!important;max-height:92vh!important;margin:0!important;
        border-radius:18px 18px 0 0!important;overflow-y:auto!important;box-shadow:0 -12px 40px rgba(15,23,42,.25)!important;
        animation:pdUp .22s ease-out!important}
    @media (min-width:640px){
        .pd{align-items:stretch!important;justify-content:flex-end!important}
        .pd .pd-box{max-width:32rem!important;height:100%!important;max-height:none!important;border-radius:0!important;
            box-shadow:-12px 0 40px rgba(15,23,42,.25)!important;animation:pdIn .22s ease-out!important}
        .pd .pd-box.pd-wide{max-width:42rem!important}
    }
    @keyframes pdIn{from{transform:translateX(100%)}to{transform:none}}
    @keyframes pdUp{from{transform:translateY(100%)}to{transform:none}}
    @media (prefers-reduced-motion:reduce){.pd .pd-box{animation:none!important}}
</style>
<script>
    (function () {
        function tutup(ov) {
            var b = ov && ov.querySelector('[data-pd-close]');
            if (b) b.click();
        }
        function terbuka(ov) { return ov.getClientRects().length > 0; }
        document.addEventListener('click', function (e) {
            var ov = e.target.closest && e.target.closest('.pd');
            if (!ov || e.target.closest('.pd-box')) return;
            tutup(ov);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            var list = document.querySelectorAll('.pd');
            for (var i = list.length - 1; i >= 0; i--) {
                if (terbuka(list[i])) { tutup(list[i]); break; }
            }
        });
    })();
</script>
@endonce
