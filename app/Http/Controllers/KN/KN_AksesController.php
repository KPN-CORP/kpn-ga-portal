<?php

namespace App\Http\Controllers\KN;

use App\Http\Controllers\Controller;
use App\Models\ApiEmpHcis;
use App\Models\BisnisUnit;
use App\Models\KN\KN_AksesBu;
use App\Models\KN\KN_Draf;
use App\Models\User;
use App\Support\KN\KN_Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Siapa boleh mengajukan (admin BU, hanya karyawan BU-nya) dan siapa admin tiap BU (superadmin).
 * Superadmin Kartu Nama sendiri hanya diatur lewat halaman Setting Access.
 */
class KN_AksesController extends Controller
{
    public function index(Request $request)
    {
        $user  = $request->user();
        $super = KN_Akses::superadmin($user);
        $buku  = KN_Akses::buAdmin($user);
        $unit  = BisnisUnit::whereIn('id_bisnis_unit', $buku)->orderBy('nama_bisnis_unit')->pluck('nama_bisnis_unit', 'id_bisnis_unit');
        $bu    = $unit->has((int) $request->query('bu')) ? (int) $request->query('bu') : (int) $unit->keys()->first();
        $peran = $super && $request->query('peran') === 'admin' ? 'admin' : 'pemohon';

        $akses = KN_AksesBu::where(['bisnis_unit_id' => $bu, 'peran' => $peran])->get()->keyBy('user_id');
        $punya = User::whereIn('id', $akses->keys())->orderBy('name')->get(['id', 'name', 'username']);

        $cari  = trim((string) $request->query('q'));
        $hasil = $bu && mb_strlen($cari) >= 2 ? $this->cari($cari, $super ? null : (string) $unit[$bu]) : collect();

        // Kesiapan BU, khusus superadmin
        $siap = $super ? $unit->map(fn ($nama, $id) => [
            'nama'    => $nama,
            'admin'   => KN_AksesBu::where(['bisnis_unit_id' => $id, 'peran' => 'admin'])->count(),
            'draf'    => KN_Draf::where(['bisnis_unit_id' => $id, 'status' => 'aktif'])->count(),
            'pemohon' => KN_AksesBu::where(['bisnis_unit_id' => $id, 'peran' => 'pemohon'])->count(),
        ]) : collect();

        return view('KN_kartunama.KN_akses_index', compact('super', 'unit', 'bu', 'peran', 'akses', 'punya', 'cari', 'hasil', 'siap'));
    }

    public function store(Request $request)
    {
        $user  = $request->user();
        $super = KN_Akses::superadmin($user);
        $data  = $request->validate([
            'bu'     => ['required', 'integer', Rule::in(KN_Akses::buAdmin($user))],
            'peran'  => ['required', Rule::in($super ? ['pemohon', 'admin'] : ['pemohon'])],
            'user'   => 'required|array|max:100',
            'user.*' => 'integer|distinct',
        ], ['user.required' => 'Centang minimal satu orang.']);

        $orang = User::whereIn('id', $data['user'])->get();
        if (!$super) {
            // Admin hanya untuk karyawan BU-nya; kiriman yang diubah manual ikut tersaring di sini
            $nama  = BisnisUnit::where('id_bisnis_unit', $data['bu'])->value('nama_bisnis_unit');
            $nik   = ApiEmpHcis::where('group_company', $nama)->whereIn('employee_id', $orang->pluck('employee_no')->filter())->pluck('employee_id')->flip();
            $orang = $orang->filter(fn ($u) => $u->employee_no && $nik->has($u->employee_no));
        }
        foreach ($orang as $o) {
            KN_Akses::beri($o, (int) $data['bu'], $data['peran'], $user->id);
        }

        return $this->kembali($data['bu'], $data['peran'])->with($orang->isEmpty() ? 'error' : 'success',
            $orang->isEmpty() ? 'Tidak ada yang ditambahkan. Orangnya harus karyawan BU ini.' : $orang->count() . ' orang mendapat akses.');
    }

    public function destroy(Request $request, KN_AksesBu $akses)
    {
        $user = $request->user();
        abort_unless(KN_Akses::kelolaBu($user, $akses->bisnis_unit_id) && ($akses->peran === 'pemohon' || KN_Akses::superadmin($user)), 403);

        $orang = User::find($akses->user_id);
        $orang ? KN_Akses::cabut($orang, $akses->bisnis_unit_id, $akses->peran) : $akses->delete();

        return $this->kembali($akses->bisnis_unit_id, $akses->peran)->with('success', 'Akses ' . ($orang->name ?? 'pengguna') . ' dicabut.');
    }

    /** @param string|null $namaBu batasi ke karyawan BU ini; null = semua (superadmin) */
    private function cari(string $cari, ?string $namaBu): Collection
    {
        $like = '%' . addcslashes($cari, '%_\\') . '%';
        // Dua query, bukan JOIN: collation tabel users dan HCIS bisa berbeda
        $nikUnit = ApiEmpHcis::where('unit', 'like', $like)->when($namaBu, fn ($q) => $q->where('group_company', $namaBu))->limit(1000)->pluck('employee_id');
        $orang   = User::where(fn ($q) => $q->where('name', 'like', $like)->orWhere('username', 'like', $like)->orWhereIn('employee_no', $nikUnit))
            ->orderBy('name')->limit(400)->get(['id', 'name', 'username', 'employee_no']);
        $hcis    = ApiEmpHcis::whereIn('employee_id', $orang->pluck('employee_no')->filter())->get(['employee_id', 'group_company', 'unit'])->keyBy('employee_id');

        return $orang->each(fn ($u) => $u->setAttribute('hcis', $hcis->get($u->employee_no)))
            ->filter(fn ($u) => $namaBu === null || $u->hcis?->group_company === $namaBu)->take(100)->values();
    }

    private function kembali(int $bu, string $peran)
    {
        return redirect()->route('KN_akses.index', ['bu' => $bu, 'peran' => $peran]);
    }
}
