<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Exports\UserAccessExport;
use App\Exports\MultipleUserAccessExport;
use App\Support\SettingAkses;
use Maatwebsite\Excel\Facades\Excel;

class SettingAccessController extends Controller
{
    public function index(Request $request)
    {
        // Sama seperti sebelumnya (tidak berubah)
        $username = $request->username;

        $employees = DB::table('api_emp_hcis')
            ->select('employee_id', 'fullname', 'group_company', 'office_area', 'unit')
            ->get();

        $usersFromApi = $employees->map(function ($emp) {
            return (object) [
                'nama_pelanggan'     => $emp->fullname,
                'username_pelanggan' => $emp->employee_id,
                'group_company'      => $emp->group_company,
                'office_area'        => $emp->office_area,
                'unit'               => $emp->unit,
            ];
        });

        $usersFromPelanggan = DB::table('tb_pelanggan')
            ->select('nama_pelanggan', 'username_pelanggan')
            ->orderBy('nama_pelanggan')
            ->get()
            ->map(function ($p) {
                $p->group_company = null;
                $p->office_area = null;
                $p->unit = null;
                return $p;
            });

        $users = $usersFromApi->concat($usersFromPelanggan)
            ->unique('username_pelanggan')
            ->sortBy('nama_pelanggan')
            ->values();

        $groupCompanies = $employees->pluck('group_company')->unique()->filter()->values();
        $officeAreas    = $employees->pluck('office_area')->unique()->filter()->values();
        $units          = $employees->pluck('unit')->unique()->filter()->values();

        $dashData = null;
        $menuData = null;
        $selectedUserName = '';

        if ($username) {
            $dashData = DB::table('tb_access_dash')
                ->where('username_access', $username)
                ->first();

            $menuData = DB::table('tb_access_menu')
                ->where('username', $username)
                ->first();

            $selected = $users->firstWhere('username_pelanggan', $username);
            if ($selected) {
                $selectedUserName = $selected->nama_pelanggan . ' (' . $selected->username_pelanggan . ')';
            } else {
                $selectedUserName = $username;
            }
        }

        $dashCols = $this->dashColumns();
        $menuCols = $this->menuColumns();
        $kelompok = SettingAkses::kelompok($dashCols, $menuCols);
        $me = $this->currentUsername();

        return view('setting-access.index', compact(
            'me',
            'users',
            'groupCompanies',
            'officeAreas',
            'units',
            'username',
            'selectedUserName',
            'dashData',
            'menuData',
            'kelompok'
        ));
    }

    /** Kolom akses dashboard (di luar kolom identitas). */
    private function dashColumns(): array
    {
        return array_values(array_diff(
            Schema::getColumnListing('tb_access_dash'),
            SettingAkses::IDENTITAS_DASH
        ));
    }

    /** Kolom akses menu (di luar kolom identitas). */
    private function menuColumns(): array
    {
        return array_values(array_diff(
            Schema::getColumnListing('tb_access_menu'),
            SettingAkses::IDENTITAS_MENU
        ));
    }

    private function currentUsername(): ?string
    {
        $u = Auth::user();
        $v = $u->username ?? $u->username_pelanggan ?? null;
        return $v === null ? null : (string) $v;
    }

    public function store(Request $request)
    {
        $request->validate(['username' => 'required|string|max:100']);
        $username = $request->username;
        $me       = $this->currentUsername();

        $dashCols = $this->dashColumns();
        $menuCols = $this->menuColumns();

        $dashUpdate = [];
        foreach ($dashCols as $f) {
            $dashUpdate[$f] = isset($request->dash[$f]) ? 1 : 0;
        }
        $menuUpdate = [];
        foreach ($menuCols as $f) {
            $menuUpdate[$f] = isset($request->menu[$f]) ? 1 : 0;
        }

        // Cegah admin mengunci dirinya sendiri dari halaman ini.
        if ($me !== null && (string) $username === $me && array_key_exists('settingan', $dashUpdate)) {
            $dashUpdate['settingan'] = 1;
        }

        DB::transaction(function () use ($username, $dashUpdate, $menuUpdate) {
            DB::table('tb_access_dash')->updateOrInsert(
                ['username_access' => $username],
                $dashUpdate
            );
            DB::table('tb_access_menu')->updateOrInsert(
                ['username' => $username],
                $menuUpdate
            );
        });

        // drms_user / drms_admin langsung berlaku di profil DRMS
        \App\Services\DrmsProfileSync::quietlyForUsernames([$username]);

        // bawa filter (g/a/u/q) supaya daftar user tidak kembali kosong
        $keep = array_filter($request->only(['g', 'a', 'u', 'q']), fn ($v) => $v !== null && $v !== '');

        return redirect()->route('setting.access.index', ['username' => $username] + $keep)
            ->with('success', 'Akses berhasil disimpan');
    }

    /**
     * Simpan akses untuk banyak user sekaligus.
     * Tiap akses bernilai: "1" (aktifkan), "0" (matikan), atau "keep" (jangan diubah).
     */
    public function bulkStore(Request $request)
    {
        $request->validate([
            'usernames' => 'required|string',
        ]);

        $usernames = json_decode($request->usernames, true);
        if (!is_array($usernames)) {
            return back()->with('error', 'Daftar user tidak valid.');
        }
        $usernames = array_values(array_unique(array_filter(array_map('strval', $usernames))));
        if (empty($usernames)) {
            return back()->with('error', 'Pilih minimal satu user.');
        }

        $me = $this->currentUsername();

        $collect = function (array $cols, $input) {
            $vals = [];
            foreach ($cols as $f) {
                $v = $input[$f] ?? 'keep';
                if ($v === '1' || $v === '0') {
                    $vals[$f] = (int) $v;
                }
            }
            return $vals;
        };
        $dashVals = $collect($this->dashColumns(), (array) $request->input('dash', []));
        $menuVals = $collect($this->menuColumns(), (array) $request->input('menu', []));

        if (empty($dashVals) && empty($menuVals)) {
            return back()->with('error', 'Belum ada akses yang diubah (semua masih "Biarkan").');
        }

        DB::transaction(function () use ($usernames, $dashVals, $menuVals, $me) {
            foreach (array_chunk($usernames, 500) as $chunk) {
                if ($dashVals) {
                    $this->applyBulk('tb_access_dash', 'username_access', $chunk, $dashVals, $this->dashColumns());
                }
                if ($menuVals) {
                    $this->applyBulk('tb_access_menu', 'username', $chunk, $menuVals, $this->menuColumns());
                }
            }
            // Jangan sampai admin yang sedang login kehilangan akses halaman ini.
            if ($me && in_array($me, $usernames, true) && array_key_exists('settingan', $dashVals)) {
                DB::table('tb_access_dash')->where('username_access', $me)->update(['settingan' => 1]);
            }
        });

        if (array_intersect(['drms_user', 'drms_admin'], array_keys($menuVals))) {
            \App\Services\DrmsProfileSync::quietlyForUsernames($usernames);
        }

        return back()->with('success', 'Akses ' . count($usernames) . ' user berhasil disimpan');
    }

    /** Update baris yang sudah ada, insert yang belum ada (tanpa N query per user). */
    private function applyBulk(string $table, string $keyCol, array $usernames, array $vals, array $allCols): void
    {
        DB::table($table)->whereIn($keyCol, $usernames)->update($vals);

        $existing = DB::table($table)->whereIn($keyCol, $usernames)->pluck($keyCol)->all();
        $missing  = array_diff($usernames, $existing);
        if ($missing) {
            // user baru: semua kolom akses diisi 0, lalu timpa dengan nilai yang diset
            $base = array_fill_keys($allCols, 0);
            $rows = array_map(fn ($u) => array_merge([$keyCol => $u], $base, $vals), array_values($missing));
            DB::table($table)->insert($rows);
        }
    }

    // Export single user (tetap)
    public function export(Request $request)
    {
        $username = $request->query('username');
        if (!$username) {
            return redirect()->back()->with('error', 'Username tidak ditemukan.');
        }
        return Excel::download(new UserAccessExport($username), 'user_access_' . $username . '.xlsx');
    }

    // Export multiple users berdasarkan filter
    public function exportAll(Request $request)
    {
        // Ambil data dari POST, bukan query string
        $usernames = [];
        if ($request->has('usernames')) {
            $usernames = json_decode($request->usernames, true) ?: [];
        } else {
            // Fallback: gunakan filter yang dikirim
            $group = $request->input('group', '');
            $area  = $request->input('area', '');
            $unit  = $request->input('unit', '');
            $search = $request->input('search', '');

            $query = DB::table('api_emp_hcis')->select('employee_id as username');

            if ($group) $query->where('group_company', $group);
            if ($area)  $query->where('office_area', $area);
            if ($unit)  $query->where('unit', $unit);
            if ($search && strlen($search) >= 3) {
                $query->where(function ($q) use ($search) {
                    $q->where('fullname', 'like', "%{$search}%")
                      ->orWhere('employee_id', 'like', "%{$search}%");
                });
            }

            $usernames = $query->pluck('username')->toArray();

            // tb_pelanggan tidak punya group/area/unit: hanya ikut kalau tidak ada filter tersebut.
            if (!$group && !$area && !$unit) {
                $queryPel = DB::table('tb_pelanggan')->select('username_pelanggan as username');
                if ($search && strlen($search) >= 3) {
                    $queryPel->where(function ($q) use ($search) {
                        $q->where('nama_pelanggan', 'like', "%{$search}%")
                          ->orWhere('username_pelanggan', 'like', "%{$search}%");
                    });
                }
                $usernames = array_unique(array_merge($usernames, $queryPel->pluck('username')->toArray()));
            }
        }

        if (empty($usernames)) {
            return redirect()->back()->with('error', 'Tidak ada user yang dipilih untuk diexport.');
        }
        
        return Excel::download(new MultipleUserAccessExport($usernames), 'all_users_access_' . date('Y-m-d') . '.xlsx');
    }
}