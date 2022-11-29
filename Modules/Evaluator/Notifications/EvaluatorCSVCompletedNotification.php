<?php

namespace Modules\Evaluator\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EvaluatorCSVCompletedNotification extends Notification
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
            'title'         => 'Evaluator CSV exporting completed',
            'description'   => 'Evaluator CSV exporting completed',
            'action_by'     => [
                'name'  => $this->user->full_name,
                'email' => $this->user->email,
                'phone' => $this->user->phone
            ],
            'fileLink' => $this->fileLink,
            'action_at'     => date('Y-m-d H:i:s'),
            'color'         => '',
            'type'          => 'Evaluator'
        ];
    }
}
