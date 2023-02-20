<?php

namespace Modules\PerformanceCoachCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATForm;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReasonMaping;

class PerformanceCoachCSATFormReasonMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachCSATFormReasonMaping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'csat_id' => PerformanceCoachCSATForm::factory(),
            'reason_id' => PerformanceCoachCSATFormReason::factory()
        ];
    }
}
