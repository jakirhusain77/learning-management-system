<?php

namespace Modules\Notification\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationTags;

class NotificationTagFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = NotificationTag::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'notification_id' => Notification::factory(),
            'tag_id' => NotificationTags::factory()
        ];
    }
}
