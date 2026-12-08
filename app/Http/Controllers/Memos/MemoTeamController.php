<?php

namespace App\Http\Controllers\Memos;

use App\Http\Controllers\Controller;
use App\Models\Memos\MemoTeam;
use App\Models\Memos\MemoTeamAdmin;
use App\Models\Memos\MemoTeamMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Halaman kelola Tim e-Memo. Hanya superadmin yang bisa masuk (lihat route: middleware 'memo.superadmin').
 * Di sini superadmin:
 *  - Membuat tim baru
 *  - Menunjuk 1 atau lebih user jadi admin tim
 *  - Menambahkan anggota ke tim + menentukan admin mana yang jadi acuan nomor memo anggota itu
 */
class MemoTeamController extends Controller
{
    public function index()
    {
        $teams = MemoTeam::with(['admins', 'members'])->withCount('members')->latest()->get();
        return view('Memos.MemoTeams.index', compact('teams'));
    }

    public function create()
    {
        $users = User::orderBy('name')->get(['id', 'name', 'username', 'email']);
        return view('Memos.MemoTeams.create', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'team_name' => 'required|string|max:255|unique:memo_teams,team_name',
        ]);

        $team = MemoTeam::create([
            'team_name' => $request->team_name,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('memo-teams.show', $team)->with('success', 'Tim berhasil dibuat. Silakan tambahkan admin & anggota.');
    }

    public function show(MemoTeam $memoTeam)
    {
        $memoTeam->load(['admins', 'members']);
        $users = User::orderBy('name')->get(['id', 'name', 'username', 'email']);

        return view('Memos.MemoTeams.show', [
            'team' => $memoTeam,
            'users' => $users,
            'otherTeams' => MemoTeam::where('id', '!=', $memoTeam->id)->orderBy('team_name')->get(['id', 'team_name']),
        ]);
    }

    public function destroy(MemoTeam $memoTeam)
    {
        $memoTeam->delete();
        return redirect()->route('memo-teams.index')->with('success', 'Tim dihapus');
    }

    /**
     * Set teks letterhead/kop tim ini (mis. "HC Corporate"). Otomatis dipakai
     * di kop semua memo tim ini (selama toggle "Tampilkan Letterhead" di memo
     * yang bersangkutan aktif).
     */
    public function updateLetterhead(Request $request, MemoTeam $memoTeam)
    {
        $request->validate([
            'letterhead_text' => 'nullable|string|max:500',
        ]);

        $memoTeam->update(['letterhead_text' => $request->letterhead_text]);

        return back()->with('success', 'Letterhead tim diperbarui');
    }

    // ---------- Kelola admin dalam tim ----------

    public function addAdmin(Request $request, MemoTeam $memoTeam)
    {
        $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
                Rule::unique('memo_team_admins', 'user_id')->where('team_id', $memoTeam->id),
            ],
            'jabatan' => 'nullable|string|max:255',
        ]);

        MemoTeamAdmin::create([
            'team_id' => $memoTeam->id,
            'user_id' => $request->user_id,
            'jabatan' => $request->jabatan,
            'assigned_by' => auth()->id(),
        ]);

        // Pastikan flag memo_admin di tb_access_menu user ini aktif supaya menu admin muncul.
        $this->ensureMemoAdminFlag($request->user_id);

        return back()->with('success', 'Admin ditambahkan ke tim');
    }

    public function removeAdmin(MemoTeam $memoTeam, User $user)
    {
        MemoTeamAdmin::where('team_id', $memoTeam->id)->where('user_id', $user->id)->delete();
        return back()->with('success', 'Admin dikeluarkan dari tim');
    }

    /**
     * Ubah jabatan admin yang sudah terdaftar di tim ini. Jabatan ini yang otomatis
     * dipakai mengisi "Penandatangan" & "Jabatan" pada memo yang dibuat tim ini.
     */
    public function updateAdminJabatan(Request $request, MemoTeam $memoTeam, User $user)
    {
        $request->validate([
            'jabatan' => 'nullable|string|max:255',
        ]);

        MemoTeamAdmin::where('team_id', $memoTeam->id)
            ->where('user_id', $user->id)
            ->update(['jabatan' => $request->jabatan]);

        return back()->with('success', 'Jabatan admin diperbarui');
    }

    // ---------- Kelola anggota dalam tim ----------

    public function addMember(Request $request, MemoTeam $memoTeam)
    {
        $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
                Rule::unique('memo_team_members', 'user_id')->where('team_id', $memoTeam->id),
            ],
            'responsible_admin_id' => [
                'nullable',
                Rule::exists('memo_team_admins', 'user_id')->where('team_id', $memoTeam->id),
            ],
        ]);

        // Kalau tim cuma punya 1 admin, otomatis pakai admin itu tanpa perlu dipilih manual.
        $responsibleAdminId = $request->responsible_admin_id;
        if (!$responsibleAdminId) {
            $adminIds = $memoTeam->admins()->pluck('users.id');
            if ($adminIds->count() === 1) {
                $responsibleAdminId = $adminIds->first();
            }
        }

        MemoTeamMember::create([
            'team_id' => $memoTeam->id,
            'user_id' => $request->user_id,
            'responsible_admin_id' => $responsibleAdminId,
            'assigned_by' => auth()->id(),
        ]);

        return back()->with('success', 'Anggota ditambahkan ke tim');
    }

    public function removeMember(MemoTeam $memoTeam, User $user)
    {
        MemoTeamMember::where('team_id', $memoTeam->id)->where('user_id', $user->id)->delete();
        return back()->with('success', 'Anggota dikeluarkan dari tim');
    }

    /**
     * Pindahkan anggota ke tim lain dalam satu langkah (keluar dari tim asal + masuk tim tujuan).
     * Memo yang sudah dibuat tetap tercatat di tim lamanya (nomor memo tidak berubah);
     * memo baru otomatis memakai tim & admin acuan yang baru.
     */
    public function moveMember(Request $request, MemoTeam $memoTeam, User $user)
    {
        $request->validate([
            'to_team_id' => ['required', 'integer', 'exists:memo_teams,id', Rule::notIn([$memoTeam->id])],
            'responsible_admin_id' => [
                'nullable',
                Rule::exists('memo_team_admins', 'user_id')->where('team_id', (int) $request->input('to_team_id')),
            ],
        ], [
            'to_team_id.not_in' => 'Pilih tim tujuan yang berbeda dari tim asal.',
        ]);

        $target = MemoTeam::findOrFail($request->integer('to_team_id'));

        abort_unless(
            MemoTeamMember::where('team_id', $memoTeam->id)->where('user_id', $user->id)->exists(),
            404,
            'User bukan anggota tim ini'
        );

        DB::transaction(function () use ($memoTeam, $target, $user, $request) {
            $responsibleAdminId = $request->input('responsible_admin_id');
            if (!$responsibleAdminId) {
                $adminIds = $target->admins()->pluck('users.id');
                $responsibleAdminId = $adminIds->count() === 1 ? $adminIds->first() : null;
            }

            MemoTeamMember::where('team_id', $memoTeam->id)->where('user_id', $user->id)->delete();

            MemoTeamMember::updateOrCreate(
                ['team_id' => $target->id, 'user_id' => $user->id],
                ['responsible_admin_id' => $responsibleAdminId, 'assigned_by' => auth()->id()]
            );
        });

        return back()->with('success', $user->name . ' dipindahkan ke tim ' . $target->team_name);
    }

    public function updateMemberAdmin(Request $request, MemoTeam $memoTeam, User $user)
    {
        $request->validate([
            'responsible_admin_id' => [
                'required',
                Rule::exists('memo_team_admins', 'user_id')->where('team_id', $memoTeam->id),
            ],
        ]);

        MemoTeamMember::where('team_id', $memoTeam->id)
            ->where('user_id', $user->id)
            ->update(['responsible_admin_id' => $request->responsible_admin_id]);

        return back()->with('success', 'Admin penanggung jawab nomor memo diperbarui');
    }

    /**
     * Set flag memo_admin di tb_access_menu jadi 1 untuk user yang baru ditunjuk jadi admin tim,
     * kalau baris akses-nya sudah ada. Sesuaikan nama tabel/kolom kalau berbeda di instalasi Anda.
     */
    private function ensureMemoAdminFlag(int $userId): void
    {
        $user = User::find($userId);
        if (!$user || !$user->username) {
            return;
        }

        \Illuminate\Support\Facades\DB::table('tb_access_menu')
            ->where('username', $user->username)
            ->update(['memo_admin' => 1]);
    }
}
