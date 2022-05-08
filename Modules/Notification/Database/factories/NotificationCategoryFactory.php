<?php

namespace Modules\Notification\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\NotificationCategory;

class NotificationCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = NotificationCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $title = $this->faker->unique()->randomElement([
            NotificationCategory::CATEGORY_1,
            NotificationCategory::CATEGORY_2,
            NotificationCategory::CATEGORY_3,
            NotificationCategory::CATEGORY_4,
            NotificationCategory::CATEGORY_5,
        ]);
        return [
            'title' => $title,
            'colour' => strtolower($title),
            'created_by' => User::factory()
        ];
    }
}
