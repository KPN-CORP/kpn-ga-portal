<?php

namespace App\Http\Controllers\Memos;

use App\Http\Controllers\Controller;
use App\Models\Memos\MemoReminder;
use App\Models\Memos\Memos;
use Illuminate\Http\Request;

/** Pengingat memo milik user yang sedang login. */
class MemoReminderController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Memos::class);
        abort_unless(MemoReminder::enabled(), 404);

        $user = auth()->user();
        $with = ['memo:id,memo_number,perihal,status,team_id,created_by', 'memo.creator:id,name'];

        $due = MemoReminder::forUser($user)->active()->with($with)->orderBy('remind_until')->get();
        $upcoming = MemoReminder::forUser($user)->with($with)
            ->whereNull('done_at')->where('remind_from', '>', today()->toDateString())
            ->orderBy('remind_from')->limit(100)->get();

        return view('Memos.Reminders.index', compact('due', 'upcoming'));
    }

    /** Pasang / ubah / hapus (kosong) pengingat sendiri dari halaman detail memo. */
    public function save(Request $request, Memos $memo)
    {
        abort_unless(MemoReminder::enabled(), 404);
        $this->authorize('view', $memo);
        $request->validate(MemoReminder::rules(), MemoReminder::messages());

        $range = MemoReminder::rangeFrom($request->input('remind_from'), $request->input('remind_until'));
        if ($error = MemoReminder::rangeError($range, MemoReminder::rangeFor($memo, auth()->id()))) {
            return back()->withInput()->withErrors(['remind_from' => $error]);
        }

        MemoReminder::setFor($memo, auth()->id(), $range);

        return redirect()->route('memos.show', $memo)
            ->with('reminder_saved', $range ? 'Pengingat dipasang.' : 'Pengingat dihapus.');
    }

    /** Berhenti diingatkan sebelum rentangnya habis. */
    public function done(int $reminder)
    {
        $this->authorize('viewAny', Memos::class);
        abort_unless(MemoReminder::enabled(), 404);

        MemoReminder::whereKey($reminder)->where('user_id', auth()->id())
            ->whereNull('done_at')->update(['done_at' => now()]);

        return redirect()->route('memo-reminders.index')->with('success', 'Pengingat ditandai selesai');
    }
}
