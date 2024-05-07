<?php

namespace Modules\StudentDashboardManagement\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyComment;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class StudentDashboardJourneyCommentFactory extends Factory
{

    protected $model = StudentDashboardJourneyComment::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $existingStepMappingIds = StudentDashboardJourneyStepsMapping::pluck('id')->toArray();
        $existingStepIds = StudentDashboardJourneyStep::pluck('id')->toArray();

        return [
            'step_mapping_id' => $this->faker->randomElement($existingStepMappingIds),
            'feedback' => $this->faker->paragraph(),
            'type' => $this->faker->randomElement(
                [StudentDashboardJourneyComment::FEEDBACK, StudentDashboardJourneyComment::REASON]
            ),
            'step_id' => $this->faker->randomElement($existingStepIds),
        ];
    }
}
