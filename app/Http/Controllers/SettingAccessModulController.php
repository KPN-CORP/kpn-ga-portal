<?php

namespace App\Http\Controllers;

use App\Services\DrmsProfileSync;
use App\Support\SettingAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Tab "Akses khusus modul" di Setting Access.
 * Semua tabel & kolom berasal dari SettingAkses::daftar(), tidak pernah dari input.
 */
class SettingAccessModulController extends Controller
{
    public function index(Request $request)
    {
        $daftar = SettingAkses::daftar();
        $tautan = SettingAkses::tautan();

        // Hanya modul yang punya isi di tab ini, urutan mengikuti SettingAkses::MODUL
        $punyaIsi = array_merge(array_column($daftar, 'modul'), array_keys(array_filter($tautan)));
        $modul    = array_filter(SettingAkses::MODUL, fn ($k) => in_array($k, $punyaIsi, true), ARRAY_FILTER_USE_KEY);

        $aktif = (string) $request->query('m', '');
        if (!isset($modul[$aktif])) {
            $aktif = array_key_first($modul);
        }

        $bagian = array_filter($daftar, fn ($d) => $d['modul'] === $aktif);
        $tipe   = collect($bagian)->flatMap(fn ($d) => array_column($d['field'], 1))->unique()->all();
        $pilihan = $this->pilihan($tipe);

        foreach ($bagian as $kunci => $d) {
            $bagian[$kunci]['baris'] = $this->baris($d);
        }

        // Mode ubah: ?ubah=<bagian>&id=<pk>
        $ubah = null;
        $kunciUbah = (string) $request->query('ubah', '');
        if (isset($bagian[$kunciUbah]) && empty($bagian[$kunciUbah]['flag'])) {
            $baris = $bagian[$kunciUbah]['baris']->firstWhere($bagian[$kunciUbah]['pk'], (int) $request->query('id'));
            if ($baris) {
                $ubah = ['bagian' => $kunciUbah, 'baris' => $baris];
            }
        }

        return view('setting-access.modul', [
            'modul'   => $modul,
            'aktif'   => $aktif,
            'bagian'  => $bagian,
            'pilihan' => $pilihan,
            // [[id, label], ...] supaya urutan nama tidak diacak browser (key angka di objek JS selalu diurutkan)
            'sumber'  => collect($pilihan)->only(['user', 'pelanggan'])
                ->map(fn ($p) => collect($p)->map(fn ($t, $id) => [$id, $t])->values()),
            'tautan'  => $tautan[$aktif] ?? [],
            'ubah'    => $ubah,
        ]);
    }

    public function store(Request $request, string $bagian)
    {
        $d    = $this->definisi($bagian);
        $data = $this->validasi($request, $bagian, $d);

        if (!empty($d['flag'])) {
            $profil = DB::table($d['tabel'])->where('user_id', $data['user_id']);
            if (!(clone $profil)->exists() && $d['tabel'] === 'drms_user_profiles') {
                DrmsProfileSync::quietly([$data['user_id']]);
            }
            if (!(clone $profil)->exists()) {
                $this->gagal($bagian, 'user_id', 'User ini belum punya profil DRMS. Coba lagi beberapa saat lagi.');
            }
            $profil->update([$d['flag'] => 1] + $this->stempel($d, false));
        } else {
            $this->cekDobel($bagian, $d, $data);
            DB::table($d['tabel'])->insert($data + $this->stempel($d, true));
        }
        $this->sinkronDrms($d, [$data]);

        return $this->selesai($d, $bagian, 'tambah', $data, 'ditambahkan');
    }

    public function update(Request $request, string $bagian, int $id)
    {
        $d = $this->definisi($bagian);
        abort_if(!empty($d['flag']), 404);

        $lama = DB::table($d['tabel'])->where($d['pk'], $id)->first();
        abort_if(!$lama, 404);

        $data = $this->validasi($request, $bagian, $d);
        $this->cekDobel($bagian, $d, $data, $id);
        DB::table($d['tabel'])->where($d['pk'], $id)->update($data + $this->stempel($d, false));
        $this->sinkronDrms($d, [(array) $lama, $data]);

        return $this->selesai($d, $bagian, 'ubah', ['lama' => (array) $lama, 'baru' => $data], 'diperbarui');
    }

    public function destroy(string $bagian, int $id)
    {
        $d     = $this->definisi($bagian);
        $query = DB::table($d['tabel'])->where($d['pk'], $id);
        $lama  = (clone $query)->first();
        abort_if(!$lama, 404);

        if (!empty($d['flag'])) {
            $query->update([$d['flag'] => 0] + $this->stempel($d, false));
            $lama = ['user_id' => $lama->user_id];
        } else {
            $query->delete();
        }
        $this->sinkronDrms($d, [(array) $lama]);

        return $this->selesai($d, $bagian, 'hapus', (array) $lama, 'dihapus');
    }

    // ------------------------------------------------------------------

    /**
     * Approver pengganti mengubah approver_user_id user-nya dan is_approver si approver:
     * sinkronkan profil DRMS keduanya (nilai lama & baru) saat itu juga.
     */
    private function sinkronDrms(array $d, array $barisList): void
    {
        if ($d['tabel'] !== 'stock_ctl_approver_override') {
            return;
        }
        $ids = [];
        foreach ($barisList as $b) {
            foreach (['id_user', 'id_approver'] as $k) {
                if (!empty($b[$k])) {
                    $ids[] = (int) $b[$k];
                }
            }
        }
        DrmsProfileSync::quietly($ids);
    }

    // ------------------------------------------------------------------

    private function definisi(string $bagian): array
    {
        return SettingAkses::daftar()[$bagian] ?? abort(404);
    }

    private function baris(array $d)
    {
        $q = DB::table($d['tabel'])->select(array_merge([$d['pk']], array_keys($d['field'])));
        if (!empty($d['flag'])) {
            $q->where($d['flag'], 1);
        }
        return $q->orderBy($d['pk'])->get();
    }

    /** Isi dropdown, hanya untuk tipe yang dipakai modul yang sedang dibuka. [id => label] */
    private function pilihan(array $tipe): array
    {
        $p = [];
        if (in_array('user', $tipe, true)) {
            $p['user'] = DB::table('users')->orderBy('name')->get(['id', 'name', 'username'])
                ->mapWithKeys(fn ($u) => [$u->id => trim($u->name . ' (' . $u->username . ')')])->all();
        }
        if (in_array('pelanggan', $tipe, true)) {
            $p['pelanggan'] = DB::table('tb_pelanggan')->orderBy('nama_pelanggan')
                ->get(['id_pelanggan', 'nama_pelanggan', 'username_pelanggan'])
                ->mapWithKeys(fn ($u) => [$u->id_pelanggan => trim($u->nama_pelanggan . ' (' . $u->username_pelanggan . ')')])->all();
        }
        if (array_intersect(['bu', 'area_kerja'], $tipe)) {
            $p['bu'] = DB::table('tb_bisnis_unit')->orderBy('nama_bisnis_unit')->pluck('nama_bisnis_unit', 'id_bisnis_unit')->all();
        }
        if (in_array('area_kerja', $tipe, true)) {
            $p['area_kerja'] = DB::table('stock_ctl_area_kerja')->orderBy('nama_area')->get(['id_area_kerja', 'nama_area', 'id_bisnis_unit'])
                ->mapWithKeys(fn ($a) => [$a->id_area_kerja => $a->nama_area . ' - ' . ($p['bu'][$a->id_bisnis_unit] ?? 'tanpa BU')])->all();
        }
        if (in_array('area_drms', $tipe, true)) {
            $p['area_drms'] = $this->areaDrms();
        }
        return $p;
    }

    private function areaDrms(): array
    {
        $area = collect(['drms_user_profiles', 'drms_admin_areas', 'drms_admin_emails'])
            ->flatMap(fn ($t) => DB::table($t)->whereNotNull('area')->where('area', '!=', '')->distinct()->pluck('area'))
            ->unique()->sort()->values();
        return $area->combine($area)->all();
    }

    private function validasi(Request $request, string $bagian, array $d): array
    {
        $aturan = $nama = [];
        foreach ($d['field'] as $kolom => [$label, $tipe, $wajib]) {
            $r = [$wajib ? 'required' : 'nullable'];
            array_push($r, ...match ($tipe) {
                'user'       => ['integer', Rule::exists('users', 'id')],
                'pelanggan'  => ['integer', Rule::exists('tb_pelanggan', 'id_pelanggan')],
                'bu'         => ['integer', Rule::exists('tb_bisnis_unit', 'id_bisnis_unit')],
                'area_kerja' => ['integer', Rule::exists('stock_ctl_area_kerja', 'id_area_kerja')],
                'area_drms'  => ['string', Rule::in(array_keys($this->areaDrms()))],
                'email'      => ['string', 'email', 'max:255'],
                'ya_tidak'   => ['boolean'],
                default      => ['string', 'max:100'],
            });
            $aturan[$kolom] = $r;
            $nama[$kolom]   = strtolower($label);
        }

        $pesan = [
            'required' => 'Kolom :attribute wajib diisi.',
            'exists'   => 'Pilih :attribute dari daftar yang tersedia.',
            'integer'  => 'Pilih :attribute dari daftar yang tersedia.',
            'in'       => 'Pilih :attribute dari daftar yang tersedia.',
            'email'    => 'Format email tidak valid.',
            'max'      => 'Kolom :attribute maksimal :max karakter.',
        ];
        $valid = $request->validateWithBag($bagian, $aturan, $pesan, $nama);

        $data = [];
        foreach ($d['field'] as $kolom => [, $tipe]) {
            $v = $valid[$kolom] ?? null;
            $data[$kolom] = match (true) {
                $tipe === 'ya_tidak'        => (int) (bool) $v,
                $v === null || $v === ''    => null,
                $tipe === 'email'           => strtolower(trim($v)),
                default                     => $v,
            };
        }

        if (isset($d['beda']) && (int) $data[$d['beda'][0]] === (int) $data[$d['beda'][1]]) {
            $this->gagal($bagian, $d['beda'][1], 'Approver pengganti tidak boleh user itu sendiri.');
        }
        // Area kerja harus milik bisnis unit yang dipilih, kalau tidak emailnya tidak akan pernah cocok.
        if (!empty($data['id_area_kerja']) && !empty($data['id_bisnis_unit'])) {
            $buArea = DB::table('stock_ctl_area_kerja')->where('id_area_kerja', $data['id_area_kerja'])->value('id_bisnis_unit');
            if ((int) $buArea !== (int) $data['id_bisnis_unit']) {
                $this->gagal($bagian, 'id_area_kerja', 'Area kerja ini bukan milik bisnis unit yang dipilih.');
            }
        }
        return $data;
    }

    private function cekDobel(string $bagian, array $d, array $data, ?int $kecuali = null): void
    {
        $q = DB::table($d['tabel']);
        foreach ($d['unik'] as $k) {
            $data[$k] === null ? $q->whereNull($k) : $q->where($k, $data[$k]);
        }
        if ($kecuali !== null) {
            $q->where($d['pk'], '!=', $kecuali);
        }
        if ($q->exists()) {
            $this->gagal($bagian, $d['unik'][0], 'Data ini sudah ada di daftar.');
        }
    }

    private function gagal(string $bagian, string $kolom, string $pesan): never
    {
        throw ValidationException::withMessages([$kolom => $pesan])->errorBag($bagian);
    }

    private function stempel(array $d, bool $baru): array
    {
        $kolom = $baru ? $d['stempel'] : array_intersect($d['stempel'], ['updated_at']);
        return array_fill_keys($kolom, now());
    }

    private function selesai(array $d, string $bagian, string $aksi, array $data, string $kata)
    {
        Log::info('Setting Access modul: ' . $aksi, ['bagian' => $bagian, 'oleh_user_id' => Auth::id(), 'data' => $data]);

        return redirect()->to(route('setting.access.modul', ['m' => $d['modul']]) . '#' . $bagian)
            ->with('success', $d['judul'] . ': data berhasil ' . $kata . '.');
    }
}
