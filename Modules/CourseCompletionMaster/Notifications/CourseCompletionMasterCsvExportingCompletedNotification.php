<?php

namespace Modules\CourseCompletionMaster\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CourseCompletionMasterCsvExportingCompletedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(protected $fileLink, protected $user)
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
            'title'         => 'CourseCompletionMaster CSV exporting completed',
            'description'   => 'CourseCompletionMaster CSV exporting completed',
            'action_by'     => [
                'name'  => $this->user->full_name,
                'email' => $this->user->email,
                'phone' => $this->user->phone
            ],
            'fileLink'      => $this->fileLink,
            'action_at'     => date('Y-m-d H:i:s'),
            'color'         => '',
            'type'          => 'Course Completion Master'
        ];
    }
}
