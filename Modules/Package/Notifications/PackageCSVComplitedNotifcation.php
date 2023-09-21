<?php
namespace Modules\Package\Notifications;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
class PackageCSVComplitedNotification extends Notification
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
            'title' => 'Package CSV exporting completed',
            'description' =>
                'Package csv export completed, Find the link below.',
            'color' => '',
            'fileLink' => $this->fileLink,
            'type' => 'Role',
            'action_by' => [
                'name' => $this->user->full_name,
                'email' => $this->user->email,
                'phone' => $this->user->phone
            ],
            'action_at' => now()
        ];
    }
}