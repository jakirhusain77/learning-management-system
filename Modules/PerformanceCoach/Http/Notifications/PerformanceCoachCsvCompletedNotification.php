<?php

namespace Modules\PerformanceCoach\Http\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PerformanceCoachCsvCompletedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(protected $fileLink, protected $user)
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
            'title' => 'Performance Coach CSV Exporting Completed',
            'description' => 'Performance Coach CSV Exporting Completed',
            'action_by' => [
                'name' => $this->user->full_name,
                'email' => $this->user->email,
                'phone' => $this->user->phone
            ],
            'action_at' => date('Y-m-d H:i:s'),
            'fileLink' => $this->fileLink,
            'type' => 'Enrollment',
            'color' => ''
        ];
    }
}
