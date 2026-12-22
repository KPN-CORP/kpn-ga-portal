<?php

namespace App\Console\Commands;

use App\Models\Memos\MemoTemplateReminder;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Email pengingat template memo: 1 email per user per hari, berisi semua template yang sedang
 * masuk rentang pengingatnya. Dijadwalkan sekali sehari. Email yang gagal tidak ditandai
 * terkirim, jadi aman dijalankan ulang manual.
 */
class SendMemoReminders extends Command
{
    protected $signature = 'memo:send-reminders {--dry-run : Tampilkan penerima tanpa mengirim}';
    protected $description = 'Kirim email pengingat bulanan template memo ke user yang memasangnya';

    public function handle(): int
    {
        if (!MemoTemplateReminder::enabled()) {
            $this->info('Pengingat memo tidak aktif.');
            return self::SUCCESS;
        }

        $today = today()->toDateString();
        $userIds = MemoTemplateReminder::all()->filter->isActive()->pluck('user_id')->unique();
        $sent = $failed = 0;

        foreach (User::whereIn('id', $userIds)->get() as $user) {
            // Akses e-Memo atau templatenya sudah dicabut: tidak diemail.
            if (blank($user->email) || $user->cannot('viewAny', \App\Models\Memos\Memos::class)) {
                continue;
            }

            $reminders = MemoTemplateReminder::activeFor($user)
                ->filter(fn ($r) => $r->last_emailed_on?->toDateString() !== $today);

            if ($this->option('dry-run')) {
                $reminders->each(fn ($r) => $this->line("{$user->email} <- {$r->template->name}"));
                continue;
            }

            // Tandai sebelum mengirim, supaya dua proses tidak mengirim email ganda.
            $claimed = $reminders->filter(fn ($r) => MemoTemplateReminder::whereKey($r->id)
                ->where(fn ($q) => $q->whereNull('last_emailed_on')->orWhere('last_emailed_on', '<', $today))
                ->update(['last_emailed_on' => $today]) === 1);

            if ($claimed->isEmpty()) {
                continue;
            }

            if ($this->send($user, $claimed)) {
                $sent++;
            } else {
                $failed++;
                MemoTemplateReminder::whereKey($claimed->pluck('id')->all())->update(['last_emailed_on' => null]);
            }
        }

        if ($sent || $failed) {
            Log::info('Pengingat memo', compact('sent', 'failed'));
        }
        $this->info("Email pengingat memo terkirim: {$sent}, gagal: {$failed}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** BCC dari config; tidak dikirim kalau penerimanya alamat yang sama (supaya tidak dobel). */
    private function bcc(string $to): string
    {
        $bcc = trim((string) config('memo.reminder_bcc'));

        return strcasecmp($bcc, trim($to)) === 0 ? '' : $bcc;
    }

    private function send(User $user, Collection $reminders): bool
    {
        try {
            if (!function_exists('kirimEmail')) {
                require_once config('memo.email_helper');
            }

            $subject = $reminders->count() === 1
                ? 'Pengingat: ' . $reminders->first()->template->name
                : "Pengingat: {$reminders->count()} memo rutin";

            return (bool) kirimEmail(
                $user->email,
                $user->name,
                mb_substr('[E-Memo] ' . preg_replace('/\s+/', ' ', $subject), 0, 200),
                view('Memos.Reminders.email', [
                    'name' => $user->name,
                    'reminders' => $reminders,
                    'url' => rtrim(config('app.url'), '/'),
                ])->render(),
                $this->bcc($user->email)
            );
        } catch (\Throwable $e) {
            Log::error('Email pengingat memo gagal: ' . $e->getMessage());
            return false;
        }
    }
}
