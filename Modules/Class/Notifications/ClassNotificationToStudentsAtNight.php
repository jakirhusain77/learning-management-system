<?php

namespace Modules\Class\Notifications;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClassNotificationToStudentsAtNight extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(protected $class, protected $student)
    {
        //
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

    public function toMail($notifiable)
    {
        return (new MailMessage())
            ->subject(
                'Reminder 1: Class Notification - ' .
                    Carbon::make($this->class->class_start)?->format('d-m-Y')
            )
            ->view('emails.class.class_notification_to_students_at_night', [
                'className' => $this->class->classes->class_name,
                'classTime' => Carbon::make($this->class->class_start)?->format(
                    'd-m-Y h:i A'
                ),
                'classLink' => $this->class->classes->zoom_join_url,
                'studentName' => $this->student->full_name
            ]);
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
            'title' =>
                'Today you have a class at ' .
                Carbon::make($this->class->class_start)?->format('Y-m-d h:i A'),
            'description' => "Class name is {$this->class->classes->class_name}",
            'type' => 'Class'
        ];
    }
}
