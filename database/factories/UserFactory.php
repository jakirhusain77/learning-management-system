<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Country\Entities\Country;

class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'title' => ($title = $this->faker->randomElement(['Mr.', 'Mrs.'])),
            'first_name' => ($firstName = $this->faker->firstNameMale()),
            'last_name' => ($lastName = $this->faker->lastName()),
            'full_name' => $title . ' ' . $firstName . ' ' . $lastName,
            'country_id' => Country::query()->firstOrCreate([
                'id' => 99,
                'short' => 'IN',
                'name' => 'INDIA',
                'common_name' => 'India',
                'iso3' => 'IND',
                'num_code' => 356,
                'phone_code' => 91
            ]),
            'forum_text' => null,
            'phone' => $this->faker->phoneNumber(),
            'status' => $this->faker->numberBetween(0, 2),
            'email' => $this->faker->unique()->safeEmail(),
            'kanboard_id' => 65,
            'calendly_link' => $this->faker->unique()->url(),
            'email_verified_at' => now(),
            'password' =>
                '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
            'remember_token' => Str::random(10)
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     *
     * @return Factory
     */
    public function unverified()
    {
        return $this->state(function (array $attributes) {
            return [
                'email_verified_at' => null
            ];
        });
    }
}
