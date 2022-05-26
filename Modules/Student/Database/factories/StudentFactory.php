<?php

namespace Modules\Student\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Modules\Student\Entities\Student;

class StudentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'reg_code' => 'LS/' . $this->faker->unique()->randomNumber(),
            'full_name' => $this->faker->unique()->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'date_of_birth' => $this->faker->date(),
            'gender' => $this->faker->randomElement(['male', 'female']),
            'father_name' => $this->faker->name('male'),
            'address' => $this->faker->streetAddress(),
            'pin_code' => $this->faker->postcode(),
            'city' => $this->faker->city(),
            'state' => $this->faker->city(),
            'country' => $this->faker->country(),
            'linked_in_link' => $this->faker->url(),
            'phone' => $this->faker->unique()->phoneNumber(),
            'kanboard_id' => $this->faker->randomElement([706, 707]),
            'enrollment_form_filled_at' => $this->faker->dateTime(),
            'password' => Hash::make('password'),
            'forum_id' => 2,
            'forum_access_token' => env('VANILLA_ADMIN_TOKEN'),
            'status' => $this->faker->randomElement([
                Student::PENDING,
                Student::ACTIVE,
                Student::DISABLED
            ]),
            'created_by' => User::factory()
        ];
    }
}
