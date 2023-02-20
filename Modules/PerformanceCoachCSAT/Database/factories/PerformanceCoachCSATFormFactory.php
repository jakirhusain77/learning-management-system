<?php

namespace Modules\PerformanceCoachCSAT\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATForm;
use Modules\Student\Entities\Student;

class PerformanceCoachCSATFormFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachCSATForm::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'call_id' => PerformanceCoachCallSchedule::factory(),
            'performance_coach_id' => User::factory(),
            'rating' => $this->faker->numberBetween(1, 5),
            'status' => $this->faker->randomElement([
                PerformanceCoachCSATForm::STATUS_TYPE_1,
                PerformanceCoachCSATForm::STATUS_TYPE_2,
                PerformanceCoachCSATForm::STATUS_TYPE_3
            ])
        ];
    }
}
