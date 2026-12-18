<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Pemberitahuan lonceng: dokumen/paket untuk user ini sudah sampai di Lantai 47. */
class MailingDiLantai47 extends Notification
{
    use Queueable;

    /** @param array<int, string> $resi */
    public function __construct(protected array $resi)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $jumlah = count($this->resi);
        $contoh = implode(', ', array_slice($this->resi, 0, 3)) . ($jumlah > 3 ? ', ...' : '');

        return [
            'message' => "{$jumlah} dokumen/paket untuk Anda sudah di Lantai 47 ({$contoh}).",
            'url' => route('mailing.index'),
        ];
    }
}
