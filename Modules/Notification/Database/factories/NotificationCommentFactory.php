<?php

namespace Modules\Notification\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationComment;

class NotificationCommentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = NotificationComment::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'notification_id'       => Notification::factory(),
            'comment'               => $this->faker->sentence(2),
            'created_by'            => User::factory(),
        ];
    }
}
