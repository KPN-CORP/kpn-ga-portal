<?php

namespace App\Http\Controllers\budget_c;

use App\Http\Controllers\Controller;
use App\Http\Requests\budget_r\SimpanKategoriRequest;
use App\Models\budget_m\BudgetAkses;
use App\Models\budget_m\BudgetItem;
use App\Models\budget_m\BudgetKategori;
use App\Models\budget_m\BudgetPicHead;
use App\Models\budget_m\BudgetPicTugas;
use App\Models\budget_m\BudgetSub;
use App\Models\budget_m\BudgetTahun;
use App\Models\User;
use App\Support\budget_s\BudgetKunci;
use App\Support\budget_s\BudgetCatat;
use App\Support\budget_s\BudgetPeran;
use Illuminate\Http\Request;

/** Master tahun, kategori, subkategori. Tahun/kunci/hapus: Admin (dijaga di route). Tambah kategori: Admin dan Dept Head. Tambah sub: Admin, Dept Head, dan PIC (di kategori Dept Head-nya yang boleh ia ubah). Ubah: Admin, Dept Head, dan PIC (sebatas bagian yang ditugaskan). */
class MasterController extends Controller
{
    public function index(Request $r)
    {
        $admin = BudgetPeran::isAdmin(auth()->user());
        $tahun = $admin ? BudgetTahun::orderByDesc('tahun')->get() : collect();
        $pengunci = User::whereIn('id', $tahun->pluck('dikunci_oleh')->filter())->pluck('name', 'id');

        // Info per subkategori: di tahun mana item tampil (sama dengan yang tampil di halaman Budget) dan Dept Head pemilik item-nya
        $user = auth()->user();
        $daftarTahun = BudgetTahun::daftar();
        // Default tahun berjalan (atau tahun terbaru bila belum terdaftar); "semua" menampilkan semua tahun
        $tahunPilih = $r->query('tahun') === 'semua' ? null : BudgetTahun::pilih($r->query('tahun'));
        if ($tahunPilih !== null && !in_array($tahunPilih, $daftarTahun, true)) {
            $tahunPilih = BudgetTahun::pilih(null);
        }

        $tahunSub = [];   // sub_id => [tahun => jumlah item]
        $kepalaId = [];   // sub_id => [dept_head_id => true]
        foreach ($daftarTahun as $y) {
            if ($tahunPilih && $y !== $tahunPilih) {
                continue;
            }
            BudgetItem::terlihatOleh($user)->berlakuDi($y)->get(['id', 'sub_id', 'dept_head_user_id'])
                ->each(function ($i) use (&$tahunSub, &$kepalaId, $y) {
                    $tahunSub[$i->sub_id][$y] = ($tahunSub[$i->sub_id][$y] ?? 0) + 1;
                    if ($i->dept_head_user_id) {
                        $kepalaId[$i->sub_id][(int) $i->dept_head_user_id] = true;
                    }
                });
        }
        $kepalaSub = collect($kepalaId)->map(fn ($ids) => collect(array_keys($ids))->map(fn ($id) => BudgetPeran::namaDept($id))->unique()->sort()->values()->all())->all();

        // Urutan: nama Dept (A-Z), nama orangnya, lalu angka urut, baru nama kategori. Tanpa pemilik ("Umum") paling akhir.
        $kategori = BudgetKategori::terlihatOleh()->with(['subs', 'pemilik'])->get()
            ->sortBy(fn ($k) => $k->kunciUrut())->values();
        if ($tahunPilih) {
            // Hanya kategori dan subkategori yang punya item di tahun yang dipilih
            // Subkategori yang belum punya item sama sekali (baru dibuat) tetap tampil supaya langsung bisa diisi
            $subBaru = BudgetSub::doesntHave('items')->pluck('id')->flip();
            $kategori = $kategori->each(fn ($k) => $k->setRelation('subs', $k->subs->filter(fn ($sb) => isset($tahunSub[$sb->id]) || $subBaru->has($sb->id))->values()))
                ->filter(fn ($k) => $k->subs->isNotEmpty())->values();
        }

        // PIC yang dibatasi penugasan hanya melihat subkategori yang ditugaskan (atau yang berisi item yang ditugaskan)
        if (BudgetPeran::picDibatasi($user)) {
            $subBoleh = BudgetSub::terlihatOleh($user)->pluck('id')->flip();
            $kategori = $kategori->each(fn ($k) => $k->setRelation('subs', $k->subs->filter(fn ($sb) => $subBoleh->has($sb->id))->values()))
                ->filter(fn ($k) => $k->subs->isNotEmpty() || BudgetPeran::bisaUbahKategori($k, $user))->values();
        }

        // Hak ubah per baris, dan PIC penanggung jawab per kategori/sub (hanya untuk Admin dan Dept Head)
        $bolehUbahK = $kategori->mapWithKeys(fn ($k) => [$k->id => BudgetPeran::bisaUbahKategori($k, $user)])->all();
        $bolehUbahS = [];
        foreach ($kategori as $k) {
            foreach ($k->subs as $sb) {
                $sb->setRelation('kategori', $k);
                $bolehUbahS[$sb->id] = BudgetPeran::bisaUbahSub($sb, $user);
            }
        }
        $picKat = [];
        $picSub = [];
        if (BudgetPeran::fiturPicAktif() && !BudgetPeran::isPic($user)) {
            $tugas = BudgetPicTugas::query()
                ->when(BudgetPeran::isDeptHead($user), fn ($q) => $q->where('dept_head_user_id', $user->id))
                ->whereNull('item_id')->get();
            $namaPic = User::whereIn('id', $tugas->pluck('pic_user_id')->unique())->pluck('name', 'id');
            foreach ($tugas as $t) {
                $nm = $namaPic[$t->pic_user_id] ?? ('#' . $t->pic_user_id);
                if ($t->sub_id) {
                    $picSub[$t->sub_id][] = $nm;
                } elseif ($t->kategori_id) {
                    $picKat[$t->kategori_id][] = $nm;
                }
            }
        }

        return view('budget_p.master.index', [
            'bolehTambah' => BudgetPeran::bisaTambahMaster($user),
            'bolehTambahSub' => $kategori->mapWithKeys(fn ($k) => [$k->id => BudgetPeran::bisaTambahSub($k, $user)])->all(),
            'bolehUbahK' => $bolehUbahK,
            'bolehUbahS' => $bolehUbahS,
            'picKat' => $picKat,
            'picSub' => $picSub,
            'tahunList' => $tahun,
            'pengunci' => $pengunci,
            'kategori' => $kategori,
            'pilihanPemilik' => $this->pilihanPemilik(),
            'tahunSub' => $tahunSub,
            'kepalaSub' => $kepalaSub,
            'daftarTahun' => $daftarTahun,
            'tahunPilih' => $tahunPilih,
        ]);
    }

    public function tambahTahun(Request $r)
    {
        $r->validate(['tahun' => ['required', 'integer', 'between:2000,2100', 'unique:budget_tahun,tahun']]);
        $baru = BudgetTahun::create(['tahun' => (int) $r->input('tahun')]);
        BudgetTahun::lupakanDaftar();
        BudgetCatat::tulis('tambah', 'tahun', $baru->id, 'Tahun anggaran ' . $baru->tahun, null, $baru->getAttributes(), ['tahun' => (int) $baru->tahun]);
        return back()->with('ok', 'Tahun anggaran ' . $r->input('tahun') . ' ditambahkan.');
    }

    public function kunci(Request $r, int $tahun)
    {
        $row = BudgetTahun::where('tahun', $tahun)->first();
        abort_unless($row, 404);
        $sebelum = $row->getAttributes();
        BudgetKunci::kunci($tahun, $r->user());
        BudgetCatat::tulis('kunci', 'tahun', $row->id, 'Kunci tahun ' . $tahun, $sebelum, $row->fresh()->getAttributes(), ['tahun' => $tahun]);
        return back()->with('ok', 'Tahun ' . $tahun . ' dikunci. Dept Head dan PIC tidak bisa lagi mengubah budget bulanan.');
    }

    public function buka(int $tahun)
    {
        $row = BudgetTahun::where('tahun', $tahun)->first();
        abort_unless($row, 404);
        $sebelum = $row->getAttributes();
        BudgetKunci::buka($tahun);
        BudgetCatat::tulis('buka', 'tahun', $row->id, 'Buka kunci tahun ' . $tahun, $sebelum, $row->fresh()->getAttributes(), ['tahun' => $tahun]);
        return back()->with('ok', 'Kunci tahun ' . $tahun . ' dibuka.');
    }

    /** Dept Head yang boleh jadi pemilik kategori baru, menurut peran pengguna: id => nama. */
    protected function pilihanPemilik(): \Illuminate\Support\Collection
    {
        $user = auth()->user();
        $peran = BudgetPeran::peran($user);

        $ids = match ($peran) {
            BudgetPeran::ADMIN => BudgetAkses::where('peran', BudgetPeran::DEPT_HEAD)->where('aktif', true)->pluck('user_id'),
            BudgetPeran::DEPT_HEAD => collect([$user->id]),
            BudgetPeran::PIC => BudgetPicHead::where('pic_user_id', $user->id)->where('aktif', true)->pluck('dept_head_user_id'),
            default => collect(),
        };

        return User::whereIn('id', $ids)->orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => BudgetPeran::namaDeptLengkap($u->id)]);
    }

    /** Pemilik kategori: Admin memilih (kosong = umum), Dept Head dirinya, PIC salah satu Dept Head-nya. */
    protected function tentukanPemilik($r): ?int
    {
        $pilihan = $this->pilihanPemilik();
        $in = $r->filled('dept_head_user_id') ? (int) $r->input('dept_head_user_id') : null;

        if (BudgetPeran::isAdmin($r->user())) {
            abort_if($in !== null && !$pilihan->has($in), 422, 'Dept Head tidak valid.');
            return $in;
        }
        if ($in === null && $pilihan->count() === 1) {
            return (int) $pilihan->keys()->first();
        }
        abort_unless($in !== null && $pilihan->has($in), 403);
        return $in;
    }

    public function simpanKategori(SimpanKategoriRequest $r)
    {
        $user = $r->user();
        $admin = BudgetPeran::isAdmin($user);
        $ubah = $r->filled('id');
        $ubahKategori = $ubah && $r->input('jenis') === 'kategori';

        // PIC boleh menambah SUBkategori (di kategori Dept Head-nya yang boleh ia ubah), tetapi tidak menambah kategori baru
        if (!$ubah && $r->input('jenis') === 'kategori' && !BudgetPeran::bisaTambahMaster($user)) {
            return back()->withErrors(['master' => 'PIC tidak bisa menambah kategori baru. Minta Dept Head menambahkannya; Anda tetap bisa menambah subkategori di kategori yang ditugaskan kepada Anda.']);
        }
        $data = [
            'nama' => $r->input('nama'),
            'urut' => (int) $r->input('urut', 0),
            // Menambah baru oleh non-Admin selalu aktif. Mengubah kategori/subkategori: Admin, Dept Head, dan PIC boleh ubah status.
            'aktif' => ($admin || $ubah) ? $r->boolean('aktif') : true,
        ];

        if ($r->input('jenis') === 'kategori') {
            if ($ubahKategori && !$admin) {
                // Dept Head: kategori miliknya. PIC: kategori Dept Head-nya (bila dibatasi: yang ditugaskan). Kategori Umum hanya Admin. Pemilik tidak bisa dipindah.
                $k = BudgetKategori::findOrFail($r->input('id'));
                abort_unless(BudgetPeran::bisaUbahKategori($k, $user), 403);
                $data['dept_head_user_id'] = $k->dept_head_user_id;
            } else {
                $data['dept_head_user_id'] = $this->tentukanPemilik($r);
            }

            $kembar = BudgetKategori::where('nama', $data['nama'])
                ->where(fn ($q) => $data['dept_head_user_id']
                    ? $q->where('dept_head_user_id', $data['dept_head_user_id'])
                    : $q->whereNull('dept_head_user_id'))
                ->when($r->filled('id'), fn ($q) => $q->where('id', '<>', $r->input('id')))
                ->exists();
            if ($kembar) {
                return back()->withErrors(['master' => 'Kategori dengan nama itu sudah ada pada Dept Head yang sama.']);
            }

            if ($r->filled('id')) {
                $k = BudgetKategori::findOrFail($r->input('id'));
                $sebelum = $k->getAttributes();
                $k->update($data);
                BudgetCatat::tulis('ubah', 'kategori', $k->id, $k->nama, $sebelum, $k->getAttributes());
            } else {
                $k = BudgetKategori::create($data);
                BudgetCatat::tulis('tambah', 'kategori', $k->id, $k->nama, null, $k->getAttributes());
            }
            return back()->with('ok', 'Kategori disimpan.');
        }

        $data['kategori_id'] = (int) $r->input('kategori_id');
        if ($ubah && !$admin) {
            // Dept Head dan PIC hanya boleh mengubah subkategori Dept Head-nya (bukan Umum; PIC yang dibatasi: yang ditugaskan), dan tidak memindahnya ke kategori lain
            $s = BudgetSub::with('kategori')->findOrFail($r->input('id'));
            $data['kategori_id'] = (int) $s->kategori_id;
            abort_unless(BudgetPeran::bisaUbahSub($s, $user), 403);
        }
        abort_unless(BudgetKategori::terlihatOleh($user)->whereKey($data['kategori_id'])->exists(), 403);
        if (!$ubah) {
            $induk = BudgetKategori::findOrFail($data['kategori_id']);
            abort_unless(BudgetPeran::bisaTambahSub($induk, $user), 403, 'Anda tidak bisa menambah subkategori di kategori ini.');
        }

        if ($r->filled('id')) {
            $s = BudgetSub::findOrFail($r->input('id'));
            $sebelum = $s->getAttributes();
            $s->update($data);
            BudgetCatat::tulis('ubah', 'sub', $s->id, $s->nama, $sebelum, $s->getAttributes());
        } else {
            $s = BudgetSub::create($data);
            BudgetCatat::tulis('tambah', 'sub', $s->id, $s->nama, null, $s->getAttributes());
        }
        return back()->with('ok', 'Subkategori disimpan.');
    }

    public function hapusKategori(BudgetKategori $kategori)
    {
        abort_unless(BudgetPeran::bisaHapusKategori(auth()->user()), 403, 'PIC tidak boleh menghapus kategori.');
        if ($kategori->subs()->exists()) {
            return back()->withErrors(['master' => 'Kategori masih punya subkategori. Hapus atau nonaktifkan saja.']);
        }
        $sebelum = $kategori->getAttributes();
        $kategori->delete();
        BudgetCatat::tulis('hapus', 'kategori', $kategori->id, $kategori->nama, $sebelum, null);
        return back()->with('ok', 'Kategori dihapus.');
    }

    public function hapusSub(BudgetSub $sub)
    {
        if ($sub->items()->exists()) {
            return back()->withErrors(['master' => 'Subkategori masih dipakai item. Nonaktifkan saja.']);
        }
        $sebelum = $sub->getAttributes();
        $sub->delete();
        BudgetCatat::tulis('hapus', 'sub', $sub->id, $sub->nama, $sebelum, null);
        return back()->with('ok', 'Subkategori dihapus.');
    }
}