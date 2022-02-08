<?php

namespace Modules\Topic\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Topic\Entities\Topic;

class TopicDocDetailFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Topic\Entities\TopicDocDetail::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'topic_id' => Topic::factory()->create(),
            'title' => $this->faker->sentence(10),
            'link' => $this->faker->url(),
            'note' => $this->faker->paragraph(),
            'created_by' => User::factory()->create()
        ];
    }
}
