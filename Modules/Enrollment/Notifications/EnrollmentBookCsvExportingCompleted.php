<?php

namespace Modules\Enrollment\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EnrollmentBookCsvExportingCompleted extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected $fileLink)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via(mixed $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray(mixed $notifiable): array
    {
        return [
            'title'         => 'Enrollment Book CSV Exporting Completed',
            'description'   => 'Enrollment Book CSV Exporting Completed',
            'action_by'     => [
                'name'  => $this->user->full_name,
                'email' => $this->user->email,
                'phone' => $this->user->phone
            ],
            'action_at'     => date('Y-m-d H:i:s'),
            'fileLink'      => $this->fileLink,
            'type'          => 'Enrollment Book',
            'color'         => ''
        ];
    }
}
