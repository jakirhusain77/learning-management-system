<?php

namespace Modules\Notification\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\PackageNotification;
use Modules\Package\Entities\Package;

class PackageNotificationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PackageNotification::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'notification_id' => Notification::factory(),
            'package_id' => Package::factory()
        ];
    }
}
