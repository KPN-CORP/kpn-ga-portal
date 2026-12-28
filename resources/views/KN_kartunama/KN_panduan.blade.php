@extends('layouts.KN_sidebar')
@section('title', 'Cara Pakai Kartu Nama')
@section('content')
    @if(\App\Support\KN\KN_Akses::superadmin(auth()->user()))
        <div class="fd-sec"><h2>Superadmin</h2><ol class="kn-langkah">
            <li><b>Buka Akses</b>Tabel di atas menunjukkan BU yang belum siap.</li>
            <li><b>Tunjuk admin</b>Pilih BU, pilih "Admin BU", cari namanya, centang, lalu beri akses.</li>
            <li><b>Pantau</b>Buka Proses Pengajuan. Yang menunggu 3 hari atau lebih diberi tanda merah.</li>
            <li><b>Gantikan bila perlu</b>Superadmin bisa mengerjakan semua tugas admin untuk semua BU.</li>
        </ol></div>
    @endif
    <div class="fd-sec"><h2>Admin: menyiapkan draf</h2><ol class="kn-langkah">
        <li><b>Cara cepat: duplikat contoh</b>Di menu Draf, pilih "Contoh siap pakai", tekan Duplikat, sesuaikan, lalu aktifkan. Draf buatan sendiri bisa dihapus.</li>
        <li><b>Atau siapkan empat gambar</b>Contoh jadi dan desain kosong, masing-masing depan dan belakang.</li>
        <li><b>Tambah draf</b>Isi nama, ukuran kartu, lalu unggah gambarnya.</li>
        <li><b>Buat field</b>Teks, Unggah gambar, atau QR kontak. Geser ke posisinya, tarik sudutnya untuk besar kecil, lalu simpan.</li>
        <li><b>Atur QR kontak</b>Pada field teks, pilih "Isi QR": Nama, Jabatan, Telepon, atau Email.</li>
        <li><b>Aktifkan</b>Draf langsung bisa dipilih pemohon BU Anda.</li>
        <li><b>Beri akses pemohon</b>Di menu Akses, cari nama atau unit kerja, lalu centang.</li>
    </ol></div>
    <div class="fd-sec"><h2>Admin: memproses pengajuan</h2><ol class="kn-langkah">
        <li><b>Periksa</b>Pengajuan masuk setelah disetujui atasan. Setujui, minta revisi, atau tolak.</li>
        <li><b>Cetak</b>Unduh PDF. Halaman 1 depan, halaman 2 belakang. Pindai QR dari hasil cetak pertama.</li>
        <li><b>Tandai siap</b>Isi lokasi pengambilan.</li>
        <li><b>Selesai</b>Pemohon mengonfirmasi, atau admin yang menandai.</li>
    </ol></div>
@endsection
