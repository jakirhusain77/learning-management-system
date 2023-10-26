<?php

namespace Modules\Package\Events;

use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;


class PackageUpdateStudentCompleted
{
    use SerializesModels;

    public $userEmail;

    /**
     * Create a new event instance.
     *
     * @param string $userEmail
     * @return void
     */
    public function __construct($userEmail)
    {
        $this->userEmail = $userEmail;
    }

    /**
     * Get the channels the event should be broadcast on.
     *
     * @return array
     */
    public function broadcastOn()
    {
        return [];
    }
}
