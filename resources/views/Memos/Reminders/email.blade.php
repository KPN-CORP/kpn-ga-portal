@include('emails.seragam', [
    'jenis' => 'pengingat',
    'modul' => 'e-Memo',
    'judul' => 'Memo rutin perlu dibuat',
    'nama' => $name,
    'isi' => 'Memo rutin berikut perlu dibuat sekarang:',
    'rincian' => $reminders->map(fn ($r) => [
        $r->template->name,
        new \Illuminate\Support\HtmlString(e($r->periodLabel()) . '<br><a href="' . e($url . '/memos/create?template=' . $r->template_id) . '" style="color:#9a3412;font-weight:bold;">Buat memo</a>'),
    ])->all(),
    'tombol' => ['Lihat pengingat', $url . '/memo-reminders'],
    'catatan' => 'Anda menerima email ini sesuai pengingat yang Anda pasang sendiri. Kalau sudah dikerjakan, tandai selesai di halaman Pengingat.',
])
