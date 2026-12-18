<?php

namespace App\Services;

use App\Models\ApiEmpHcis;
use App\Models\BisnisUnit;
use App\Models\Drms\DrmsUserProfile;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Menyusun drms_user_profiles dari users + HCIS + override approver + tb_access_menu.
 *
 * Dipanggil langsung saat data sumber berubah (simpan akses, override approver, user baru,
 * selesai sinkron HCIS) supaya profil DRMS ikut berubah saat itu juga. Command
 * drms:sync-profiles memakai kelas yang sama sebagai jaring pengaman.
 *
 * Semua data sumber dimuat sekali di awal: database ada di server lain, jadi query per user
 * (cara lama) membuat satu kali sinkron butuh puluhan menit.
 */
class DrmsProfileSync
{
    /**
     * Profil ID yang area, approver_user_id, is_approver, is_drms_user, is_drms_admin-nya dikunci.
     * business_unit_id & unit tetap ikut sync normal.
     */
    public const LOCKED_PROFILE_IDS = [44, 133, 1121];

    /**
     * Sinkron tanpa melempar error: dipakai dari controller/observer supaya kegagalan sinkron
     * tidak menggagalkan aksi user. Cron drms:sync-profiles akan membetulkannya nanti.
     *
     * @param  iterable<int>|null  $userIds  null = semua user
     */
    public static function quietly(?iterable $userIds = null): void
    {
        try {
            app(self::class)->sync($userIds);
        } catch (\Throwable $e) {
            Log::error('DRMS profile sync gagal: ' . $e->getMessage(), ['user_ids' => $userIds]);
        }
    }

    /** @param iterable<string> $usernames */
    public static function quietlyForUsernames(iterable $usernames): void
    {
        $usernames = array_values(array_filter(array_map('strval', is_array($usernames) ? $usernames : iterator_to_array($usernames))));
        if (!$usernames) {
            return;
        }
        try {
            $ids = User::whereIn('username', $usernames)->pluck('id')->all();
        } catch (\Throwable $e) {
            Log::error('DRMS profile sync gagal: ' . $e->getMessage(), ['usernames' => $usernames]);
            return;
        }
        if ($ids) {
            self::quietly($ids);
        }
    }

    /**
     * @param  iterable<int>|null  $userIds  null = semua user
     * @param  callable(string):void|null  $line  penerima pesan [OVERRIDE]/[LOCKED]/[FORCE-APPROVER]
     * @return array{total:int, created:int, updated:int}
     */
    public function sync(?iterable $userIds = null, ?callable $line = null): array
    {
        if ($userIds !== null) {
            $userIds = array_values(array_unique(array_map('intval', is_array($userIds) ? $userIds : iterator_to_array($userIds))));
            if (!$userIds) {
                return ['total' => 0, 'created' => 0, 'updated' => 0];
            }
        }

        // Satu sinkron dalam satu waktu: user_id di drms_user_profiles tidak unik,
        // dua proses yang membuat profil baru bersamaan bisa menghasilkan baris ganda.
        return Cache::lock('drms-profile-sync', 300)->block(60, fn () => $this->run($userIds, $line ?? fn () => null));
    }

    private function run(?array $userIds, callable $line): array
    {
        $users = User::query()
            ->when($userIds !== null, fn ($q) => $q->whereIn('id', $userIds))
            ->orderBy('id')
            ->get(['id', 'username', 'employee_no']);

        $empNos    = $users->pluck('employee_no')->filter()->unique()->values()->all();
        $usernames = $users->pluck('username')->filter()->unique()->values()->all();

        // HCIS per employee_id (sama dengan ->first() lama: id terkecil menang)
        $hcisByEmp = $this->firstBy(
            ApiEmpHcis::whereIn('employee_id', $empNos)->orderBy('id')->get(),
            'employee_id'
        );

        // employee_no yang punya bawahan di HCIS
        $hasSubordinate = array_flip(
            ApiEmpHcis::whereIn('manager_l1_id', $empNos)->distinct()->pluck('manager_l1_id')->all()
        );

        // Atasan L1 dari HCIS -> user id
        $managerEmpNos = $hcisByEmp->pluck('manager_l1_id')->filter()->unique()->values()->all();
        $userIdByEmpNo = $this->firstBy(
            User::whereIn('employee_no', $managerEmpNos)->orderBy('id')->get(['id', 'employee_no']),
            'employee_no'
        )->map->id;

        $buByName = $this->firstBy(BisnisUnit::orderBy('id_bisnis_unit')->get(), 'nama_bisnis_unit');

        $overrides = DB::table('stock_ctl_approver_override')->orderBy('id')->get();
        $overrideByUser       = $this->firstBy($overrides, 'id_user');
        $overriddenApproverIds = array_flip($overrides->pluck('id_approver')->filter()->unique()->all());

        // tb_access_menu per username (relasi hasOne User::accessMenu)
        $accessByUsername = $this->firstBy(
            DB::table('tb_access_menu')->whereIn('username', $usernames)->orderBy('id')
                ->get(['username', 'drms_user', 'drms_admin']),
            'username'
        );

        $profiles = $this->firstBy(
            DrmsUserProfile::whereIn('user_id', $users->pluck('id'))->orderBy('id')->get(),
            'user_id'
        );

        $created = 0;
        $updated = 0;

        foreach ($users as $user) {
            $empNo = $user->employee_no;
            $hcis  = $empNo !== null ? $hcisByEmp->get($empNo) : null;

            $businessUnitId = null;
            if ($hcis && $hcis->group_company) {
                $businessUnitId = $buByName->get($hcis->group_company)?->id_bisnis_unit;
            }

            $existing = $profiles->get($user->id);
            $isLocked = $existing && in_array($existing->id, self::LOCKED_PROFILE_IDS);

            // === OVERRIDE APPROVER ===
            $override = $overrideByUser->get($user->id);
            $approverUserId = null;
            if ($override && $override->id_approver) {
                $approverUserId = $override->id_approver;
                $line("  [OVERRIDE] User {$user->username} menggunakan approver override ID: {$approverUserId}");
            } elseif ($hcis && $hcis->manager_l1_id) {
                $approverUserId = $userIdByEmpNo->get($hcis->manager_l1_id);
            }

            $isApprover = $hcis && isset($hasSubordinate[$empNo]);

            $access      = $user->username !== null ? $accessByUsername->get($user->username) : null;
            $isDrmsUser  = $access && $access->drms_user;
            $isDrmsAdmin = $access && $access->drms_admin;

            $areaToSave = $hcis->office_area ?? null;

            if ($isLocked) {
                $areaToSave     = $existing->area;
                $approverUserId = $existing->approver_user_id;
                $isApprover     = $existing->is_approver;
                $isDrmsUser     = $existing->is_drms_user;
                $isDrmsAdmin    = $existing->is_drms_admin;

                $line("  [LOCKED] User {$user->username} (ID profil {$existing->id}): area, approver_user_id, is_approver, is_drms_user, is_drms_admin dipertahankan dari data lama.");
            }

            // Dipakai sebagai approver override siapapun -> wajib is_approver, locked ataupun tidak.
            if (isset($overriddenApproverIds[$user->id])) {
                if (!$isApprover) {
                    $line("  [FORCE-APPROVER] User {$user->username} dijadikan is_approver=true karena dipakai sebagai override L1.");
                }
                $isApprover = true;
            }

            $profile = $existing ?? new DrmsUserProfile(['user_id' => $user->id]);
            $profile->fill([
                'business_unit_id' => $businessUnitId,
                'unit'             => $hcis->unit ?? null,
                'area'             => $areaToSave,
                'approver_user_id' => $approverUserId,
                'is_approver'      => $isApprover,
                'is_drms_user'     => $isDrmsUser,
                'is_drms_admin'    => $isDrmsAdmin,
            ]);

            if (!$profile->exists) {
                $profile->save();
                $created++;
            } elseif ($profile->isDirty()) {
                $profile->save();
                $updated++;
            }
        }

        return ['total' => $users->count(), 'created' => $created, 'updated' => $updated];
    }

    /** Kunci koleksi dengan kolom $key; baris pertama yang menang. */
    private function firstBy($rows, string $key)
    {
        $out = [];
        foreach ($rows as $r) {
            $k = $r->{$key};
            if ($k !== null && !isset($out[$k])) {
                $out[$k] = $r;
            }
        }
        return collect($out);
    }
}
