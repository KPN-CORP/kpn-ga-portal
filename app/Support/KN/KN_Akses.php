<?php

namespace App\Support\KN;

use App\Models\ApiEmpHcis;
use App\Models\BisnisUnit;
use App\Models\KN\KN_AksesBu;
use App\Models\KN\KN_Draf;
use App\Models\KN\KN_Pengajuan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses modul Kartu Nama.
 * Peran  : tb_access_menu.KN_user / KN_admin / KN_superadmin. Menu dashboard: tb_access_dash.KN_dash.
 * BU     : KN_akses_bu. Pemohon tanpa baris di sana memakai BU-nya di HCIS.
 * Atasan : tidak perlu dicentang, ditentukan dari approver pengganti atau HCIS.
 */
class KN_Akses
{
    public static function superadmin(User $user): bool
    {
        return (bool) $user->accessMenu?->KN_superadmin;
    }

    public static function admin(User $user): bool
    {
        return self::superadmin($user) || (bool) $user->accessMenu?->KN_admin;
    }

    public static function pemohon(User $user): bool
    {
        return (bool) $user->accessMenu?->KN_user;
    }

    /** @return int[] BU yang boleh dikelola */
    public static function buAdmin(User $user): array
    {
        if (self::superadmin($user)) {
            return BisnisUnit::orderBy('nama_bisnis_unit')->pluck('id_bisnis_unit')->map(fn ($i) => (int) $i)->all();
        }

        return self::admin($user) ? self::buTersimpan($user->id, 'admin') : [];
    }

    /** @return int[] BU yang drafnya boleh dipakai */
    public static function buPemohon(User $user): array
    {
        if (!self::pemohon($user)) {
            return [];
        }

        return self::buTersimpan($user->id, 'pemohon') ?: array_filter([self::buHcis($user)]);
    }

    public static function kelolaBu(User $user, int $bu): bool
    {
        return in_array($bu, self::buAdmin($user), true);
    }

    public static function hcis(User $user): ?ApiEmpHcis
    {
        return $user->employee_no ? ApiEmpHcis::where('employee_id', $user->employee_no)->orderBy('id')->first() : null;
    }

    public static function buHcis(User $user): ?int
    {
        $nama = trim((string) self::hcis($user)?->group_company);
        $id   = $nama === '' ? null : BisnisUnit::where('nama_bisnis_unit', $nama)->value('id_bisnis_unit');

        return $id === null ? null : (int) $id;
    }

    /** Atasan L1: approver pengganti (Setting Access) lebih dulu, lalu HCIS. */
    public static function atasan(User $user): ?User
    {
        $id = DB::table('stock_ctl_approver_override')->where('id_user', $user->id)->value('id_approver');
        if ($id) {
            $atasan = User::find($id);
        } else {
            $nik    = self::hcis($user)?->manager_l1_id;
            $atasan = $nik ? User::where('employee_no', $nik)->orderBy('id')->first() : null;
        }

        return $atasan && $atasan->id !== $user->id ? $atasan : null;
    }

    public static function lihatDraf(User $user, KN_Draf $draf): bool
    {
        return self::kelolaBu($user, $draf->bisnis_unit_id)
            || ($draf->status === 'aktif' && in_array($draf->bisnis_unit_id, self::buPemohon($user), true));
    }

    public static function lihatPengajuan(User $user, KN_Pengajuan $p): bool
    {
        return $p->user_id === $user->id || $p->approver_id === $user->id || self::kelolaBu($user, $p->bisnis_unit_id);
    }

    /** Beri peran + BU. Kotak menu dashboard ikut muncul. */
    public static function beri(User $user, int $bu, string $peran, int $oleh): void
    {
        DB::transaction(function () use ($user, $bu, $peran, $oleh) {
            KN_AksesBu::firstOrCreate(['user_id' => $user->id, 'bisnis_unit_id' => $bu, 'peran' => $peran], ['created_by' => $oleh]);
            DB::table('tb_access_menu')->updateOrInsert(['username' => $user->username], [self::kolom($peran) => 1]);
            DB::table('tb_access_dash')->updateOrInsert(['username_access' => $user->username], ['KN_dash' => 1]);
        });
    }

    /** Cabut satu BU. Peran dimatikan bila tidak ada BU tersisa. */
    public static function cabut(User $user, int $bu, string $peran): void
    {
        DB::transaction(function () use ($user, $bu, $peran) {
            KN_AksesBu::where(['user_id' => $user->id, 'bisnis_unit_id' => $bu, 'peran' => $peran])->delete();
            if (KN_AksesBu::where(['user_id' => $user->id, 'peran' => $peran])->exists()) {
                return;
            }
            $menu = DB::table('tb_access_menu')->where('username', $user->username);
            (clone $menu)->update([self::kolom($peran) => 0]);

            $masihPerlu = (clone $menu)->where(fn ($q) => $q->where('KN_user', 1)->orWhere('KN_admin', 1)->orWhere('KN_superadmin', 1))->exists()
                || KN_Pengajuan::where('approver_id', $user->id)->where('status', 'menunggu_l1')->exists();
            if (!$masihPerlu) {
                DB::table('tb_access_dash')->where('username_access', $user->username)->update(['KN_dash' => 0]);
            }
        });
    }

    /** Atasan mendapat kotak menu Kartu Nama begitu ada pengajuan untuknya. */
    public static function tampilkanMenu(User $user): void
    {
        DB::table('tb_access_dash')->where('username_access', $user->username)->update(['KN_dash' => 1]);
    }

    private static function kolom(string $peran): string
    {
        return $peran === 'admin' ? 'KN_admin' : 'KN_user';
    }

    private static function buTersimpan(int $userId, string $peran): array
    {
        return KN_AksesBu::where(['user_id' => $userId, 'peran' => $peran])->pluck('bisnis_unit_id')->map(fn ($i) => (int) $i)->all();
    }
}
