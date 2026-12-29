<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notifikasi di portal untuk E-Supplies Bisnis Unit. */
class SuppliesBuKabar extends Notification
{
    public function __construct(private string $pesan, private string $url)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return ['message' => $this->pesan, 'url' => $this->url];
    }
}
