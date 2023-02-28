<?php

namespace Modules\PerformanceCoach\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\Student\Entities\Student;

class PerformanceCoachCallScheduleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachCallSchedule::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'performance_coach_id' => User::factory(),
            'category_id' => $this->faker->randomElement([1, 2, 3]),
            'type' => $this->faker->randomElement([
                PerformanceCoachCallSchedule::TYPE_WEEKLY,
                PerformanceCoachCallSchedule::TYPE_MONTHLY
            ]),
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH,
            'status' => PerformanceCoachCallSchedule::ACTIVE,
            'due_on' => $this->faker->dateTimeThisMonth(),
            'overdue_on' => $this->faker->dateTimeThisYear(),
            'call_initiated_on' => $this->faker->date(),
            'call_duration' => $this->faker->randomNumber()
        ];
    }
}
