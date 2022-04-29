<?php

namespace Modules\Notification\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationUser;
use Modules\Student\Entities\Student;

class NotificationUserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = NotificationUser::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'notification_id' => Notification::factory(),
            'user_id' => Student::factory()
        ];
    }
}
