<?php

namespace Modules\PerformanceCoach\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;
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
            'category_id' => PerformanceCoachCategory::factory(),
            'type' => $this->faker->randomElement([
                PerformanceCoachCallSchedule::TYPE_WEEKLY,
                PerformanceCoachCallSchedule::TYPE_MONTHLY
            ]),
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH,
            'status' => PerformanceCoachCallSchedule::ACTIVE,
            'due_on' => $this->faker->dateTimeThisMonth(),
            'overdue_on' => $this->faker->dateTimeBetween(
                today()->addDay(),
                today()->addYear()
            ),
            'call_initiated_on' => $this->faker->date(),
            'call_duration' => $this->faker->randomNumber()
        ];
    }

    // add a state for missed call
    public function missedCall(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'call_initiated_on' => null,
                'overdue_on' => today()->subDays(6)
            ];
        });
    }

    // add a state for on schedule call
    public function onScheduleCall(
        $callInitiatedOn = null,
        $overdueOn = null
    ): Factory {
        return $this->state(function (array $attributes) use (
            $callInitiatedOn,
            $overdueOn
        ) {
            return [
                'call_initiated_on' => $callInitiatedOn ?? today()->subDays(4),
                'overdue_on' => $overdueOn ?? today()->subDays(2)
            ];
        });
    }

    // add a state for slipped call
    public function slippedCall(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'call_initiated_on' => today()->subDays(4),
                'overdue_on' => today()->subDays(6)
            ];
        });
    }
}
