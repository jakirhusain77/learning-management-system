<?php

namespace Modules\PerformanceCoach\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallScheduleSlots;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;

class PerformanceCoachCallScheduleSlotsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachCallScheduleSlots::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'call_id' => PerformanceCoachCallSchedule::factory(),
            'slot_id' => PerformanceCoachSlot::factory()
        ];
    }
}
