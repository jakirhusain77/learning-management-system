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
            'phone' => $this->faker->unique()->phoneNumber(),
            'password' => Hash::make('password'),
            'status' => $this->faker->randomElement([
                Student::PENDING,
                Student::ACTIVE,
                Student::DISABLED
            ]),
            'created_by' => User::factory()
        ];
    }
}
