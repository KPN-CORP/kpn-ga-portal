<?php

namespace App\Notifications;

use App\Models\Drms\DriverRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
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
        // Email dikirim cron_email/cron_drms.php (bagian "dialihkan"), yang membaca penerima dan catatan dari notifikasi ini
        return ['database'];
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