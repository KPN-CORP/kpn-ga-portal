<?php

namespace App\Support;

/**
 * Definisi isi halaman Setting Access:
 *  - MODUL          : nama modul & urutan tampil
 *  - modulKolom()   : kolom tb_access_dash / tb_access_menu -> modul
 *  - daftar()       : akses khusus per modul yang tersimpan di tabel sendiri
 *
 * Menambah pengaturan baru cukup menambah satu entri di daftar().
 */
class SettingAkses
{
    /** Kolom identitas: BUKAN akses, tidak boleh ikut ditulis dari halaman Setting Access. */
    const IDENTITAS_DASH = ['id_access', 'username_access', 'bu_access', 'group_company', 'office_area'];
    const IDENTITAS_MENU = ['id', 'username', 'group_company', 'office_area'];

    const MODUL = [
        'messenger' => 'Messenger',
        'mailing'   => 'Mailing Room',
        'track'     => 'Track Receipt',
        'idcard'    => 'ID Card',
        'drms'      => 'DRMS (Kendaraan)',
        'apartemen' => 'Apartemen',
        'helpdesk'  => 'Helpdesk',
        'stock'     => 'Stock Control / ATK',
        'supplies'  => 'Supplies',
        'ememo'     => 'e-Memo',
        'hsrm'      => 'HSRM',
        'work'      => 'Work Reports',
        'task'      => 'Task Monitor',
        'employees' => 'Employees',
        'founddesk' => 'Founddesk',
        'bukutamu'  => 'Buku Tamu',
        'feedback'  => 'Feedback',
        'fingrab'   => 'FinGrab',
        'budgeting' => 'Budgeting',
        'kompres'   => 'Kompres File',
        'ob'        => 'Monitoring OB',
        'kartunama' => 'Kartu Nama',
        'lainnya'   => 'Sistem & lainnya',
    ];

    /** Pola dicek berurutan; kolom baru yang tidak dikenal masuk "lainnya" (tetap tampil). */
    const POLA = [
        'idcard'    => '/idcard/',
        'messenger' => '/messenger/',
        'mailing'   => '/^(ma_?room|mailing)_/',
        'track'     => '/^receipt_|_track$/',
        'drms'      => '/^(car|drms)_/',
        'apartemen' => '/^(apart|apt)_/',
        'helpdesk'  => '/^(helpdes[kt]|ga_help)_/',
        'stock'     => '/^stock_/',
        'supplies'  => '/^supplies_/',
        'ememo'     => '/^(ememo|memo)_/',
        'hsrm'      => '/^hsrm?_/',
        'work'      => '/^(work|reports)_/',
        'task'      => '/^(TaskMonitor_|is_superadmin$)/',
        'employees' => '/^(employees|emp)_/',
        'founddesk' => '/^founddesk_/',
        'bukutamu'  => '/^bukutamu_/',
        'feedback'  => '/^feedback_/',
        'fingrab'   => '/^fingrab_/',
        'budgeting' => '/^budgeting_/',
        'kompres'   => '/^kompres_/',
        'ob'        => '/^OB_/',
        'kartunama' => '/^KN_/',
    ];

    public static function modulKolom(string $kolom): string
    {
        foreach (self::POLA as $modul => $pola) {
            if (preg_match($pola, $kolom)) {
                return $modul;
            }
        }
        return 'lainnya';
    }

    /**
     * Kelompokkan kolom dash & menu per modul.
     * @return array<string, array{judul:string, kolom:array<int, array{0:string,1:string}>}>
     */
    public static function kelompok(array $dashCols, array $menuCols): array
    {
        $hasil = [];
        foreach (self::MODUL as $modul => $judul) {
            $kolom = [];
            foreach (['dash' => $dashCols, 'menu' => $menuCols] as $jenis => $cols) {
                foreach ($cols as $c) {
                    if (self::modulKolom($c) === $modul) {
                        $kolom[] = [$jenis, $c];
                    }
                }
            }
            if ($kolom) {
                $hasil[$modul] = ['judul' => $judul, 'kolom' => $kolom];
            }
        }
        return $hasil;
    }

    /**
     * Akses khusus per modul.
     *
     * tabel, pk : tabel & primary key
     * stempel   : kolom waktu yang diisi aplikasi
     * field     : kolom => [label, tipe, wajib, (bantuan)]
     *             tipe: user | pelanggan | bu | area_kerja | area_drms | email | teks | ya_tidak
     * unik      : kombinasi kolom yang tidak boleh dobel
     * flag      : bila ada, baris tidak ditambah/dihapus; hanya kolom ini yang diset 1/0
     */
    public static function daftar(): array
    {
        $user = fn (string $label = 'User') => [$label, 'user', true];

        return [
            'idcard-admin-bu' => [
                'modul' => 'idcard', 'judul' => 'Admin ID Card per bisnis unit',
                'ket'   => 'Boleh memproses ID Card dan menerima email untuk bisnis unit ini.',
                'tabel' => 'request_idcard_accesbu', 'pk' => 'id', 'stempel' => ['created_at', 'updated_at'],
                'field' => ['user_id' => $user(), 'bisnis_unit_id' => ['Bisnis unit', 'bu', true]],
                'unik'  => ['user_id', 'bisnis_unit_id'],
            ],
            'drms-area' => [
                'modul' => 'drms', 'judul' => 'Area yang dipegang admin DRMS',
                'ket'   => 'Admin DRMS yang TIDAK ada di daftar ini dianggap memegang semua area. Menghapus area terakhir seorang admin berarti admin itu menerima semua area.',
                'tabel' => 'drms_admin_areas', 'pk' => 'id', 'stempel' => ['created_at', 'updated_at'],
                'field' => ['user_id' => $user('Admin'), 'area' => ['Area', 'area_drms', true]],
                'unik'  => ['user_id', 'area'],
            ],
            'drms-l1' => [
                'modul' => 'drms', 'judul' => 'Admin yang boleh approval L1 DRMS',
                'ket'   => 'Boleh menyetujui atau menolak L1 atas nama atasan. Hanya berlaku untuk user yang juga admin DRMS.',
                'tabel' => 'drms_l1_override_admins', 'pk' => 'id', 'stempel' => ['created_at', 'updated_at'],
                'field' => ['user_id' => $user('Admin'), 'note' => ['Catatan', 'teks', false]],
                'unik'  => ['user_id'],
            ],
            'drms-superadmin' => [
                'modul' => 'drms', 'judul' => 'Superadmin DRMS (profil)',
                'ket'   => 'Membuka menu khusus superadmin DRMS. Berbeda dari centang "Drms Superadmin" di tab Per user, yang mengatur akses semua BU.',
                'tabel' => 'drms_user_profiles', 'pk' => 'id', 'stempel' => ['updated_at'],
                'field' => ['user_id' => $user()],
                'unik'  => ['user_id'], 'flag' => 'is_drms_superadmin',
            ],
            'drms-email' => [
                'modul' => 'drms', 'judul' => 'Penerima email admin DRMS',
                'ket'   => 'Bisnis unit atau area yang dikosongkan berarti menerima untuk semua.',
                'tabel' => 'drms_admin_emails', 'pk' => 'id', 'stempel' => ['created_at', 'updated_at'],
                'field' => [
                    'email' => ['Email', 'email', true], 'name' => ['Nama', 'teks', false],
                    'business_unit_id' => ['Bisnis unit', 'bu', false, 'Semua bisnis unit'],
                    'area' => ['Area', 'area_drms', false, 'Semua area'],
                ],
                'unik'  => ['email', 'business_unit_id', 'area'],
            ],
            'stock-approver' => [
                'modul' => 'stock', 'judul' => 'Approver pengganti (Stock Control & DRMS)',
                'ket'   => 'Menggantikan atasan dari data HCIS. Langsung berlaku di DRMS.',
                'tabel' => 'stock_ctl_approver_override', 'pk' => 'id', 'stempel' => ['created_at'],
                'field' => [
                    'id_user' => $user('User'), 'id_approver' => $user('Approver pengganti'),
                    'keterangan' => ['Keterangan', 'teks', false],
                ],
                'unik'  => ['id_user'], 'beda' => ['id_user', 'id_approver'],
            ],
            'stock-l1' => [
                'modul' => 'stock', 'judul' => 'Admin yang boleh approval L1 Stock Control',
                'ket'   => 'Boleh memproses approval L1 atas nama atasan.',
                'tabel' => 'stock_ctl_l1_override_admins', 'pk' => 'id', 'stempel' => ['created_at'],
                'field' => ['user_id' => $user('Admin'), 'note' => ['Catatan', 'teks', false]],
                'unik'  => ['user_id'],
            ],
            'stock-email' => [
                'modul' => 'stock', 'judul' => 'Penerima email admin Stock Control',
                'ket'   => 'Bisnis unit atau area yang dikosongkan berarti menerima untuk semua.',
                'tabel' => 'stock_ctl_admin_emails', 'pk' => 'id', 'stempel' => ['created_at'],
                'field' => [
                    'email' => ['Email', 'email', true], 'name' => ['Nama', 'teks', true],
                    'id_bisnis_unit' => ['Bisnis unit', 'bu', false, 'Semua bisnis unit'],
                    'id_area_kerja' => ['Area kerja', 'area_kerja', false, 'Semua area'],
                    'terima_laporan_stok' => ['Terima laporan stok harian', 'ya_tidak', false],
                ],
                'unik'  => ['email', 'id_bisnis_unit', 'id_area_kerja'],
            ],
            'feedback-admin' => [
                'modul' => 'feedback', 'judul' => 'Admin Feedback',
                'ket'   => 'Boleh membuka dan menangani semua feedback.',
                'tabel' => 'feedback_admins', 'pk' => 'id', 'stempel' => ['created_at', 'updated_at'],
                'field' => ['user_id' => $user()],
                'unik'  => ['user_id'],
            ],
            'fingrab-bu' => [
                'modul' => 'fingrab', 'judul' => 'Cakupan bisnis unit E-FinGrab',
                'ket'   => 'Menentukan data bisnis unit yang boleh dilihat. KPN Corporation berarti semua bisnis unit, boleh upload BCR dan memperbaiki ID. Centang "Fingrab Dash" di tab Per user juga wajib; tanpa salah satunya, akses ditolak.',
                'tabel' => 'fingrab_accesbu', 'pk' => 'id', 'stempel' => ['created_at', 'updated_at'],
                'field' => ['user_id' => $user(), 'bisnis_unit_id' => ['Bisnis unit', 'bu', true]],
                'unik'  => ['user_id', 'bisnis_unit_id'],
            ],
            'helpdesk-pic' => [
                'modul' => 'helpdesk', 'judul' => 'PIC Helpdesk per bisnis unit',
                'ket'   => 'Menerima email tiket untuk bisnis unit ini.',
                'tabel' => 'tb_pic_unit', 'pk' => 'id_pic', 'stempel' => [],
                'field' => ['id_pelanggan' => ['PIC', 'pelanggan', true], 'id_bisnis_unit' => ['Bisnis unit', 'bu', true]],
                'unik'  => ['id_pelanggan', 'id_bisnis_unit'],
            ],
        ];
    }

    /** Modul yang pengaturannya sudah punya halaman sendiri: modul => [[judul, nama route], ...]. */
    public static function tautan(): array
    {
        return [
            'drms'      => [['Data driver', 'drms.drivers.index']],
            'stock'     => [['Profil user Stock Control', 'stock-ctl.user-profil.index']],
            'ememo'     => [['Tim dan admin e-Memo', 'memo-teams.index']],
            'hsrm'      => [['Role HSRM', 'hsrm.superadmin.access.index']],
            'budgeting' => [['Akses Budgeting', 'budgeting.akses']],
            'apartemen' => [['Kode akses Apartemen', 'apartemen.admin.access-codes']],
            'supplies'  => SuppliesBuAkses::siap() ? [['Superadmin bisnis unit E-Supplies', 'supplies-bu.pengelola.index', ['jenis' => 'superadmin']]] : [],
            'kartunama' => [['Admin BU dan pemohon Kartu Nama', 'KN_akses.index']],
        ];
    }
}
