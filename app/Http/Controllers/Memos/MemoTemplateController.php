<?php

namespace App\Http\Controllers\Memos;

use App\Http\Controllers\Controller;
use App\Models\Memos\MemoSignaturePreset;
use App\Models\Memos\MemoTeam;
use App\Models\Memos\MemoTemplate;
use App\Models\Memos\MemoTemplateAssignment;
use App\Models\User;
use App\Services\Memos\MemoDocxTemplateParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Template memo.
 *  - Semua user: LIHAT & PAKAI template yang diberikan kepadanya, mengganti nama & menimpa isinya
 *    (rename/update, dicek canBeEditedBy), serta membuat dan menghapus template pribadinya sendiri.
 *  - Superadmin e-Memo: upload draf .docx, buat/ubah/hapus semua template, dan menentukan
 *    template diberikan ke siapa (tim / user / semua). Rute khusus superadmin dikunci
 *    middleware 'memo.superadmin' di routes/web.php; di sini dicek lagi sebagai pengaman.
 */
class MemoTemplateController extends Controller
{
    // ========== AKSES SEMUA USER ==========

    public function index()
    {
        $user = auth()->user();
        $isSuper = $user->isMemoSuperadmin();

        $templates = MemoTemplate::usableBy($user)->with('team')->withCount('assignments')->orderBy('name')->get()
            ->each(function (MemoTemplate $t) use ($user, $isSuper) {
                $personal = !$t->team_id && !$t->is_global && (int) $t->assignments_count === 0;
                $t->setAttribute('is_personal', $personal && (int) $t->created_by === (int) $user->id);
                // Semua template di daftar ini memang diberikan ke user -> boleh ganti nama & timpa.
                $t->setAttribute('can_edit', true);
                $t->setAttribute('can_delete', $isSuper || $t->is_personal);
            });

        return response()->json([
            'success' => true,
            'templates' => $templates,
            'personal_count' => $templates->where('is_personal', true)->count(),
            'personal_max' => MemoTemplate::MAX_PER_USER,
        ]);
    }

    public function show(MemoTemplate $memoTemplate)
    {
        abort_unless($memoTemplate->isAccessibleBy(auth()->user()), 403, 'Template ini tidak diberikan kepada Anda');

        return response()->json(['success' => true, 'template' => $memoTemplate]);
    }

    // ========== SUPERADMIN ==========

    /** Halaman kelola template: upload, daftar, pembagian. */
    public function manage()
    {
        $this->ensureSuperadmin();

        $templates = MemoTemplate::adminPool()
            ->with(['assignments.team', 'assignments.user', 'creator'])
            ->orderBy('name')->get();
        $teams = MemoTeam::orderBy('team_name')->get(['id', 'team_name']);

        return view('Memos.Settings.templates', [
            'templates' => $templates,
            'teams' => $teams,
            'maxTotal' => MemoTemplate::MAX_TOTAL,
        ]);
    }

    /** Baca draf .docx -> saran isian template (belum disimpan). */
    public function parse(Request $request, MemoDocxTemplateParser $parser)
    {
        $this->ensureSuperadmin();

        $request->validate([
            'file' => 'required|file|extensions:docx|max:5120',
        ], [
            'file.extensions' => 'File harus berformat .docx (Word).',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $file = $request->file('file');

        try {
            $parsed = $parser->parse($file->getRealPath(), $file->getClientOriginalName());
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $parsed['source_file'] = mb_substr($file->getClientOriginalName(), 0, 255);

        return response()->json(['success' => true, 'parsed' => $parsed]);
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);

        if (!auth()->user()->isMemoSuperadmin()) {
            return $this->storePersonal($request);
        }

        if (MemoTemplate::adminPool()->count() >= MemoTemplate::MAX_TOTAL) {
            return response()->json([
                'success' => false,
                'message' => 'Maksimal ' . MemoTemplate::MAX_TOTAL . ' template. Hapus template lama dulu.',
            ], 422);
        }

        $template = DB::transaction(function () use ($request) {
            $template = MemoTemplate::create(array_merge(
                $this->extractSnapshot($request),
                [
                    'team_id' => $request->filled('team_id') && MemoTeam::whereKey($request->integer('team_id'))->exists()
                        ? $request->integer('team_id') : null,
                    'name' => $request->name,
                    'source_file' => $request->filled('source_file') ? mb_substr($request->source_file, 0, 255) : null,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]
            ));

            if ($request->has('assign') || $request->has('is_global')) {
                $this->syncAssignments($template, $request);
            }

            return $template;
        });

        return response()->json(['success' => true, 'template' => $template, 'message' => 'Template tersimpan']);
    }

    /** User biasa: simpan sebagai template pribadi (tidak bisa memilih tim / membagikan). */
    private function storePersonal(Request $request)
    {
        $userId = auth()->id();

        $template = DB::transaction(function () use ($request, $userId) {
            // Kunci baris user agar dua klik bersamaan tidak melewati batas.
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();

            $count = MemoTemplate::where('created_by', $userId)->personal()->count();
            if ($count >= MemoTemplate::MAX_PER_USER) {
                return null;
            }

            return MemoTemplate::create(array_merge(
                $this->extractSnapshot($request),
                [
                    'team_id' => null,
                    'is_global' => false,
                    'name' => $request->name,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]
            ));
        });

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'Maksimal ' . MemoTemplate::MAX_PER_USER . ' template pribadi. Hapus template lama dulu.',
            ], 422);
        }

        return response()->json(['success' => true, 'template' => $template, 'message' => 'Template pribadi tersimpan']);
    }

    public function update(Request $request, MemoTemplate $memoTemplate)
    {
        $this->ensureCanEdit($memoTemplate);
        $request->validate(['name' => 'required|string|max:255']);

        $memoTemplate->update(array_merge(
            $this->extractSnapshot($request),
            ['name' => $request->name, 'updated_by' => auth()->id()]
        ));

        return response()->json(['success' => true, 'template' => $memoTemplate, 'message' => 'Template diperbarui']);
    }

    /** Ganti nama template saja (isi tidak berubah). */
    public function rename(Request $request, MemoTemplate $memoTemplate)
    {
        $this->ensureCanEdit($memoTemplate);
        $request->validate(['name' => 'required|string|max:255']);

        $memoTemplate->update(['name' => trim($request->name), 'updated_by' => auth()->id()]);

        return response()->json(['success' => true, 'template' => $memoTemplate, 'message' => 'Nama template diganti']);
    }

    public function destroy(Request $request, MemoTemplate $memoTemplate)
    {
        abort_unless(
            auth()->check() && $memoTemplate->canBeDeletedBy(auth()->user()),
            403,
            'Template bersama hanya bisa dihapus superadmin e-Memo.'
        );

        DB::transaction(function () use ($memoTemplate) {
            MemoTemplateAssignment::where('template_id', $memoTemplate->id)->delete();
            $memoTemplate->delete();
        });

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Template dihapus'])
            : back()->with('success', 'Template dihapus');
    }

    /** Tentukan template diberikan ke siapa: tim, user, atau semua. Menimpa pembagian sebelumnya. */
    public function assign(Request $request, MemoTemplate $memoTemplate)
    {
        $this->ensureSuperadmin();

        $request->validate([
            'team_ids' => 'nullable|array',
            'team_ids.*' => 'integer|exists:memo_teams,id',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
            'is_global' => 'nullable|boolean',
        ]);

        DB::transaction(fn () => $this->syncAssignments($memoTemplate, $request));

        return back()->with('success', 'Pembagian template "' . $memoTemplate->name . '" diperbarui');
    }

    /** Cari user untuk dipilih saat membagikan template (autocomplete). */
    public function searchUsers(Request $request)
    {
        $this->ensureSuperadmin();

        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $users = User::query()
            ->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%");
            })
            ->orderBy('name')->limit(20)
            ->get(['id', 'name', 'email']);

        return response()->json($users);
    }

    // ========== HELPERS ==========

    private function ensureSuperadmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->isMemoSuperadmin(), 403, 'Hanya superadmin e-Memo yang bisa mengelola template.');
    }

    private function ensureCanEdit(MemoTemplate $template): void
    {
        abort_unless(
            auth()->check() && $template->canBeEditedBy(auth()->user()),
            403,
            'Template ini tidak diberikan kepada Anda, jadi tidak bisa diubah.'
        );
    }

    private function syncAssignments(MemoTemplate $template, Request $request): void
    {
        $template->update(['is_global' => $request->boolean('is_global')]);

        MemoTemplateAssignment::where('template_id', $template->id)->delete();

        $teamIds = collect($request->input('team_ids', $request->input('assign.team_ids', [])))->filter()->unique();
        $userIds = collect($request->input('user_ids', $request->input('assign.user_ids', [])))->filter()->unique();

        foreach ($teamIds as $id) {
            MemoTemplateAssignment::create([
                'template_id' => $template->id, 'team_id' => (int) $id, 'assigned_by' => auth()->id(),
            ]);
        }
        foreach ($userIds as $id) {
            MemoTemplateAssignment::create([
                'template_id' => $template->id, 'user_id' => (int) $id, 'assigned_by' => auth()->id(),
            ]);
        }
    }

    private function extractSnapshot(Request $request): array
    {
        $dynamicColumns = $request->dynamic_columns;
        if (is_string($dynamicColumns)) {
            $dynamicColumns = json_decode($dynamicColumns, true);
        }

        $items = $request->items;
        if (is_string($items)) {
            $items = json_decode($items, true);
        }

        return [
            'perihal' => $request->perihal,
            'kepada' => $request->kepada,
            'dari' => $request->dari,
            'instruksi' => $request->instruksi,
            'bank' => $request->bank,
            'atas_nama' => $request->atas_nama,
            'no_rek' => $request->no_rek,
            'sertakan_rekening' => $request->boolean('sertakan_rekening', true),
            'paragraf_pembuka' => $request->paragraf_pembuka,
            'penutup' => $request->penutup,
            'keterangan_label' => $request->keterangan_label,
            'dynamic_columns_definition' => is_array($dynamicColumns) ? $dynamicColumns : [],
            'items' => is_array($items) ? $items : [],
            'show_items' => $request->boolean('show_items', true),
            'show_total' => $request->boolean('show_total', true),
            'signers' => MemoSignaturePreset::sanitizeSigners($request->input('signers')) ?: null,
        ];
    }
}
