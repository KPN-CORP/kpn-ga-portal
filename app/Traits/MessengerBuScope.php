<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Lingkup akses Messenger/Antaran per Business Unit (BU).
 *
 * Tingkat akses user:
 *   'all' = tb_access_menu.akses_messenger_all = 1  (super admin, semua BU)
 *   'bu'  = tb_access_menu.akses_messenger_bu  = 1  (admin BU: lihat transaksi BU-nya, HANYA BACA)
 *   'own' = selain itu                              (hanya transaksi sendiri / tugas kurir)
 *
 * BU diambil dari api_emp_hcis.group_company:
 *   - BU admin  : api_emp_hcis.employee_id = users.username (fallback employee_no, email)
 *   - BU pengirim: tb_pelanggan.username_pelanggan = api_emp_hcis.employee_id
 *
 * Admin BU tetap user biasa: izin request/status/detail miliknya tidak berubah,
 * dan aksi (cancel, kirim ulang, print) tetap hanya untuk transaksi miliknya sendiri
 * karena akses_messenger_all = 0.
 */
trait MessengerBuScope
{
    private $__msgLevel = null;
    private $__msgBuName = false;
    private $__msgBuIds = null;

    /** 'all' | 'bu' | 'own' */
    protected function messengerLevel(): string
    {
        if ($this->__msgLevel !== null) {
            return $this->__msgLevel;
        }

        $access = DB::table('tb_access_menu')->where('username', Auth::user()->username)->first();

        if ($access && isset($access->akses_messenger_all) && (int) $access->akses_messenger_all === 1) {
            return $this->__msgLevel = 'all';
        }
        if ($access && isset($access->akses_messenger_bu) && (int) $access->akses_messenger_bu === 1) {
            return $this->__msgLevel = 'bu';
        }
        return $this->__msgLevel = 'own';
    }

    protected function isBuAdmin(): bool
    {
        return $this->messengerLevel() === 'bu';
    }

    /** Nama BU (group_company) milik user yang login, null kalau tidak ketemu di api_emp_hcis. */
    protected function currentBuName(): ?string
    {
        if ($this->__msgBuName !== false) {
            return $this->__msgBuName;
        }

        $user = Auth::user();
        $bu = null;

        if (!empty($user->username)) {
            $bu = DB::table('api_emp_hcis')->where('employee_id', $user->username)->value('group_company');
        }
        if (!$bu && !empty($user->employee_no)) {
            $bu = DB::table('api_emp_hcis')->where('employee_id', $user->employee_no)->value('group_company');
        }
        if (!$bu && !empty($user->email)) {
            $bu = DB::table('api_emp_hcis')->where('email', $user->email)->value('group_company');
        }

        $bu = is_string($bu) ? trim($bu) : null;
        return $this->__msgBuName = ($bu !== '' ? $bu : null);
    }

    /**
     * id_pelanggan semua pengirim yang BU-nya sama dengan BU user login,
     * ditambah id_pelanggan user itu sendiri (supaya transaksinya sendiri selalu ikut).
     */
    protected function buPelangganIds(): array
    {
        if ($this->__msgBuIds !== null) {
            return $this->__msgBuIds;
        }

        $ids = [];
        $bu = $this->currentBuName();

        if ($bu) {
            $empIds = DB::table('api_emp_hcis')
                ->where('group_company', $bu)
                ->pluck('employee_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            foreach (array_chunk($empIds, 2000) as $chunk) {
                $found = DB::table('tb_pelanggan')
                    ->whereIn('username_pelanggan', $chunk)
                    ->pluck('id_pelanggan')
                    ->all();
                $ids = array_merge($ids, $found);
            }
        }

        $own = DB::table('tb_pelanggan')->where('id_login', Auth::id())->value('id_pelanggan');
        if ($own) {
            $ids[] = $own;
        }

        return $this->__msgBuIds = array_values(array_unique(array_map('intval', $ids)));
    }

    /** Batasi query ke pengirim se-BU. Kosong = tidak ada hasil. */
    protected function wherePengirimInBu($query, string $column = 't.pengirim')
    {
        $ids = $this->buPelangganIds();
        return $ids ? $query->whereIntegerInRaw($column, $ids) : $query->whereRaw('1 = 0');
    }

    /** Admin BU boleh MELIHAT transaksi pengirim ini (sebagai bagian dari BU-nya)? */
    protected function canViewInBu($pengirimId): bool
    {
        return $this->isBuAdmin() && in_array((int) $pengirimId, $this->buPelangganIds(), true);
    }

    /** 'saya' (default) atau 'bu' — tab di halaman list. 'bu' hanya berlaku untuk admin BU. */
    protected function resolveLingkup($request): string
    {
        return ($this->isBuAdmin() && $request->query('lingkup') === 'bu') ? 'bu' : 'saya';
    }
}
