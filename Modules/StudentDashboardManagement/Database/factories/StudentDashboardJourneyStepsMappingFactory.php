<?php

namespace Modules\StudentDashboardManagement\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class StudentDashboardJourneyStepsMappingFactory extends Factory
{
    protected $model = StudentDashboardJourneyStepsMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $subjectType = $this->faker->randomElement([
            Course::class,
            Bootcamp::class,
            Package::class
        ]);

        $subjectId = null;
        if ($subjectType === Course::class) {
            $subjectId = Course::factory()->create()->id;
        } elseif ($subjectType === Bootcamp::class) {
            $subjectId = Bootcamp::factory()->create()->id;
        }elseif($subjectType === Package::class){
            $subjectId = Package::factory()->create()->id;
        }
        $existingStudentIds = Student::pluck('id')->toArray();
        $existingStepIds = StudentDashboardJourneyStep::pluck('id')->toArray();

        return [
            'student_id' => $this->faker->randomElement($existingStudentIds),
            'step_id' => $this->faker->randomElement($existingStepIds),
            'status' => $this->faker->randomElement(
                [StudentDashboardJourneyStepsMapping::COMPLETED, StudentDashboardJourneyStepsMapping::NOT_COMPLETED]
            ),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'rating' => $this->faker->numberBetween(1, 10),
        ];
    }
}
