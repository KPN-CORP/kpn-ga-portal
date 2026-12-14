{{--
    Responsive shell - SATU aturan untuk semua layout sidebar.
    --------------------------------------------------------
    Sebelumnya tiap layout menyalin aturan ini sendiri-sendiri dengan angka berbeda
    (zoom .8 di semua ukuran layar / hanya >=1024 / hanya >=1280; drawer di 768 atau 1023).

    Aturan standar sekarang:
      - HP & tablet portrait (< 1024px) : tanpa zoom (teks normal), sidebar jadi drawer + tombol hamburger.
      - Laptop / desktop    (>= 1024px) : html zoom .8 (tampilan lama), sidebar tetap tampil.

    Ubah angka breakpoint HANYA di sini, di sidebar-enhance (default $bp) dan di blok script
    "innerWidth" tiap layout (>= 1024 / < 1024). Di-include SEKALI di <head> tiap layout sidebar,
    SETELAH <style> layout (supaya menang urutan) dan SEBELUM sidebar-enhance.
--}}
<style>
    @media (min-width: 1024px) { html { zoom: 0.8; } }
    @media (max-width: 1023px) {
        .sidebar { transform: translateX(-100%); z-index: 60; width: 16rem !important; }
        .sidebar.active { transform: translateX(0); }
    }
    @media (min-width: 1024px) { .mobile-toggle { display: none; } }
</style>
