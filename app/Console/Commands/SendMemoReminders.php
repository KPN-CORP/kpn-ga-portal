<?php

namespace App\Console\Commands;

use App\Models\Memos\MemoReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Email pengingat memo: 1 email per hari selama rentangnya, hanya ke user yang memasangnya.
 * Dijadwalkan sekali sehari. Email yang gagal tidak ditandai terkirim, jadi aman dijalankan ulang manual.
 */
class SendMemoReminders extends Command
{
    protected $signature = 'memo:send-reminders {--dry-run : Tampilkan penerima tanpa mengirim}';
    protected $description = 'Kirim email pengingat memo hari ini ke user yang memasangnya';

    public function handle(): int
    {
        if (!MemoReminder::enabled()) {
            $this->info('Pengingat memo tidak aktif.');
            return self::SUCCESS;
        }

        $dry = (bool) $this->option('dry-run');

        // User yang aksesnya ke memo sudah dicabut tidak diemail.
        $reminders = MemoReminder::with('memo.creator:id,name', 'user')
            ->active()->notEmailedToday()
            ->whereHas('memo', fn ($m) => $m->where('status', 'submitted'))
            ->get()
            ->filter(fn ($r) => filled($r->user?->email) && $r->user->can('view', $r->memo));

        if (!$dry && $reminders->isNotEmpty() && !$this->loadMailer()) {
            $this->error('Pengirim email tidak ditemukan di server ini.');
            return self::FAILURE;
        }

        $sent = $failed = 0;

        foreach ($reminders as $reminder) {
            $user = $reminder->user;

            if ($dry) {
                $this->line("{$reminder->memo->memo_number} -> {$user->email}");
                continue;
            }

            // Tandai sebelum mengirim, supaya dua proses tidak mengirim email ganda.
            $claimed = MemoReminder::whereKey($reminder->id)->active()->notEmailedToday()
                ->update(['last_emailed_on' => today()->toDateString()]);
            if (!$claimed) {
                continue;
            }

            try {
                $ok = (bool) kirimEmail($user->email, $user->name, $this->subject($reminder), $this->body($reminder, $user->name));
            } catch (\Throwable $e) {
                $ok = false;
                Log::error('Email pengingat memo gagal: ' . $e->getMessage());
            }

            if ($ok) {
                $sent++;
            } else {
                $failed++;
                MemoReminder::whereKey($reminder->id)->update(['last_emailed_on' => null]);
            }
        }

        if ($sent || $failed) {
            Log::info('Pengingat memo', compact('sent', 'failed'));
        }
        $this->info("Pengingat belum terkirim hari ini: {$reminders->count()}, terkirim: {$sent}, gagal: {$failed}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function loadMailer(): bool
    {
        if (!function_exists('kirimEmail') && is_file(config('memo.email_helper'))) {
            require_once config('memo.email_helper');
        }

        return function_exists('kirimEmail');
    }

    private function subject(MemoReminder $reminder): string
    {
        $perihal = preg_replace('/\s+/', ' ', $reminder->memo->perihal);

        return mb_substr("[E-Memo] Pengingat: {$reminder->memo->memo_number} - {$perihal}", 0, 200);
    }

    private function body(MemoReminder $reminder, ?string $name): string
    {
        return view('Memos.Reminders.email', [
            'reminder' => $reminder,
            'memo' => $reminder->memo,
            'name' => $name,
            'url' => rtrim(config('app.url'), '/') . '/memo-reminders',
        ])->render();
    }
}
