<?php

namespace Modules\PerformanceCoach\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\Student\Entities\Student;

class PerformanceCoachStartAndPauseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachStartAndPause::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'status' => PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE,
            'pause_request_on' => $this->faker->dateTimeThisMonth(),
            'pause_approved_on' => $this->faker->dateTimeThisMonth(),
            'pause_approved_by' => User::factory(),
            'resume_request_on' => $this->faker->dateTimeThisMonth(),
            'resume_approved_on' => $this->faker->dateTimeThisMonth(),
            'resume_approved_by' => User::factory(),
            'cancel_pause_request_on' => $this->faker->dateTimeThisMonth(),
            'cancel_resume_request_on' => $this->faker->dateTimeThisMonth()
        ];
    }
}
