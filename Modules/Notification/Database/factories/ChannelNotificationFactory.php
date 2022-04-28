<?php

namespace Modules\Notification\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationChannel;

class ChannelNotificationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ChannelNotification::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'notification_id' => Notification::factory(),
            'channel_id' => NotificationChannel::factory()
        ];
    }
}
