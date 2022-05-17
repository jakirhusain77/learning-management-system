<?php

namespace Modules\Notification\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;

class NotificationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Notification::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'title' => $this->faker->sentence(1),
            'content' => $this->faker->sentence(8),
            'category_id'   => $this->faker->randomElement([1, 1]),
            'scheduled_time' => now(),
            'sent_at' => now(),
            'created_by' => User::factory()
        ];
    }
}
