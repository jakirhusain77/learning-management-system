<?php

namespace Modules\StudentDashboardManagement\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use App\Models\User;

class StudentDashboardJourneyStepFactory extends Factory
{
    protected $model = StudentDashboardJourneyStep::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $stepableType = $this->faker->randomElement([
            Course::class,
            CourseCategory::class,
        ]);

        $stepableId = null;
        if ($stepableType === Course::class) {
            $stepableId = Course::factory()->create()->id;
        } elseif ($stepableType === CourseCategory::class) {
            $stepableId = CourseCategory::factory()->create()->id;
        }

        $existingUserIds = User::pluck('id')->toArray();


        return [
           'title' => $this->faker->sentence(3),
           'status' => $this->faker->randomElement(
            [StudentDashboardJourneyStep::ACTIVE, 
            StudentDashboardJourneyStep::INACTIVE]
          ),
           'parent_id' => $this->faker->numberBetween(1, 5),
           'sequence_id' => $this->faker->numberBetween(1, 3),
           'image' => $this->faker->imageUrl(),
           'stepable_id' => $stepableId,
           'stepable_type' => $stepableType,
           'type' => $this->faker->randomElement(
            [StudentDashboardJourneyStep::TYPE_ALL, 
            StudentDashboardJourneyStep::TYPE_COURSE,
            StudentDashboardJourneyStep::TYPE_BOOTCAMP, 
            StudentDashboardJourneyStep::TYPE_PACKAGE]
          ),
           'is_draft' => $this->faker->numberBetween(0, 1),
           'created_by' => $this->faker->randomElement($existingUserIds),
           'updated_by' => $this->faker->randomElement($existingUserIds)
        ];
    }
}
