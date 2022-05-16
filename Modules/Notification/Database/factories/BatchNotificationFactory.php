<?php

namespace Modules\Notification\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\Notification;

class BatchNotificationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = BatchNotification::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'notification_id' => Notification::factory(),
            'batch_id' => CourseBatch::factory()
        ];
    }
}
