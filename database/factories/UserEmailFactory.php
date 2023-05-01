<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserEmailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email' => $this->faker->unique()->safeEmail,
            'domain' => $this->faker->randomElements([
                UserEmail::TYPE_LAWSIKHO,
                UserEmail::TYPE_SKILLARBITRAGE
            ])
        ];
    }
}
