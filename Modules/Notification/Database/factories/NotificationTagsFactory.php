<?php

namespace Modules\Notification\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Notification\Entities\NotificationTags;

class NotificationTagsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = NotificationTags::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $title = $this->faker->unique()->randomElement([
            NotificationTags::TAG1,
            NotificationTags::TAG2,
            NotificationTags::TAG3,
            NotificationTags::TAG4,
            NotificationTags::TAG5,
        ]);
        return [
            'title' => $title,
            'created_by' => User::factory()
        ];
    }
}
