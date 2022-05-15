<?php
namespace Modules\Result\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;

class CourseFeaturedAssignmentMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CourseFeaturedAssignmentMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $studentAssignment = StudentAssignment::factory()->create();
        $user = User::factory()->create();
        return [
            'assignment_id' => $studentAssignment->id,
            'course_id' => $studentAssignment->enrollment->course->id,
            'result_id' => Result::factory()->create([
                'assignment_id' => $studentAssignment->id,
                'student_id' => $studentAssignment->enrollment->student_id
            ]),
            'topic_id' => $studentAssignment->assignment->topic->id,
            'status' => 1,
            'created_by' => $user->id
        ];
    }
}

