<?php

namespace Modules\PerformanceCoach\Http\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PerformanceCoachAllocation extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(protected $message, protected $student)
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
            'title'         => 'PC Allocation',
            'description'   => $this->message,
            // 'action_by'     => [
            //     'name'  => $this->user->full_name,
            //     'email' => $this->user->email,
            //     'phone' => $this->user->phone
            // ],
            'action_at'     => date('Y-m-d H:i:s'),
            // 'fileLink'      => $this->fileLink,
            'type'          => 'PC Allocation',
            'color'         => ''
        ];
    }
}
