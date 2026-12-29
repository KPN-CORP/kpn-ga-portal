<?php

namespace App\Notifications;

use App\Models\Drms\DriverRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RequestForwardedNotification extends Notification
{
    use Queueable;

    protected DriverRequest $driverRequest;
    protected User $forwardedBy;
    protected ?string $note;

    /**
     * Create a new notification instance.
     *
     * @param DriverRequest $driverRequest
     * @param User $forwardedBy
     * @param string|null $note
     */
    public function __construct(DriverRequest $driverRequest, User $forwardedBy, ?string $note = null)
    {
        $this->driverRequest = $driverRequest;
        $this->forwardedBy = $forwardedBy;
        $this->note = $note;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param mixed $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $url = url("/drms/approval/admin/{$this->driverRequest->id}/edit");

        return (new MailMessage)
            ->subject("Permintaan Transportasi Dialihkan - {$this->driverRequest->request_no}")
            ->view(['html' => 'emails.seragam', 'text' => 'emails.seragam_teks'], [
                'jenis' => 'info',
                'modul' => 'Transportasi',
                'judul' => 'Permintaan transportasi dialihkan',
                'nama' => $notifiable->name,
                'isi' => "Permintaan transportasi berikut dialihkan oleh {$this->forwardedBy->name} ke Business Unit Anda. Harap segera diproses di menu Approval Admin.",
                'rincian' => [
                    ['No. request', $this->driverRequest->request_no],
                    ['Pemohon', $this->driverRequest->requester->name],
                    ['Tanggal penggunaan', optional($this->driverRequest->usage_date)->format('d-m-Y')],
                    ['Tujuan', $this->driverRequest->destination],
                ],
                'kotak' => $this->note ? "Catatan dari pengirim: {$this->note}" : null,
                'tombol' => ['Proses permintaan', $url],
            ]);
    }

    /**
     * Get the array representation of the notification for database.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'request_id' => $this->driverRequest->id,
            'request_no' => $this->driverRequest->request_no,
            'forwarded_by' => $this->forwardedBy->name,
            'forwarded_by_id' => $this->forwardedBy->id,
            'note' => $this->note,
            'message' => "Permintaan {$this->driverRequest->request_no} dialihkan ke BU Anda oleh {$this->forwardedBy->name}.",
        ];
    }
}