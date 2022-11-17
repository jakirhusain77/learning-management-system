<?php

namespace Modules\Student\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StudentCSVCompletedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected $fileLink)
    {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'title' => 'Student CSV exporting completed',
            'description' =>
                'Student csv export completed, Find the link below.',
            'color' => '',
            'fileLink' => $this->fileLink,
            'type' => 'Student',
            'actioned_by' => [
                'name' => $this->user->full_name,
                'email' => $this->user->email,
                'phone' => $this->user->phone
            ],
            'actioned_at' => now()
        ];
    }
}
