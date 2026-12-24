<?php

namespace App\Http\Controllers\Memos;

use App\Http\Controllers\Controller;
use App\Models\Memos\Memos;
use App\Models\Memos\MemoTemplate;
use App\Models\Memos\MemoTemplateReminder;
use Illuminate\Http\Request;

/** Pengingat rutin per template (tiap bulan atau bulan pilihan), milik user yang sedang login. */
class MemoReminderController extends Controller
{
    public function index()
    {
        $this->guard();
        $user = auth()->user();

        return view('Memos.Reminders.index', [
            'active' => MemoTemplateReminder::activeFor($user),
            'templates' => MemoTemplate::usableBy($user)->orderBy('name')->get(['id', 'name']),
            'reminders' => MemoTemplateReminder::where('user_id', $user->id)->get()->keyBy('template_id'),
        ]);
    }

    /** Pasang / ubah / matikan (kosong) pengingat sendiri untuk satu template. */
    public function save(Request $request, MemoTemplate $memoTemplate)
    {
        $this->guard($memoTemplate);

        $data = $request->validate([
            'day_from'  => 'nullable|integer|between:1,31|required_with:day_until',
            'day_until' => 'nullable|integer|between:1,31',
            'months'    => 'nullable|array',
            'months.*'  => 'integer|between:1,12',
        ], [
            'day_from.required_with' => 'Isi tanggal mulai pengingat.',
            '*.between' => 'Tanggal harus antara 1 dan 31.',
            '*.integer' => 'Tanggal harus berupa angka 1 sampai 31.',
        ]);

        $from = (int) ($data['day_from'] ?? 0) ?: null;
        MemoTemplateReminder::setFor($memoTemplate, auth()->id(), $from, (int) ($data['day_until'] ?? 0) ?: null, $data['months'] ?? []);

        return redirect()->route('memo-reminders.index')->with('success', $from
            ? "Pengingat \"{$memoTemplate->name}\" disimpan."
            : "Pengingat \"{$memoTemplate->name}\" dimatikan.");
    }

    /** Selesai untuk periode ini; periode berikutnya diingatkan lagi. */
    public function done(MemoTemplate $memoTemplate)
    {
        $this->guard($memoTemplate);

        MemoTemplateReminder::where('user_id', auth()->id())->where('template_id', $memoTemplate->id)
            ->first()?->finishCurrentPeriod();

        return redirect()->route('memo-reminders.index')->with('success', "\"{$memoTemplate->name}\" selesai untuk periode ini.");
    }

    private function guard(?MemoTemplate $template = null): void
    {
        $this->authorize('viewAny', Memos::class);
        abort_unless(MemoTemplateReminder::enabled(), 404);
        abort_unless(!$template || $template->isAccessibleBy(auth()->user()), 403, 'Template ini tidak diberikan kepada Anda');
    }
}
