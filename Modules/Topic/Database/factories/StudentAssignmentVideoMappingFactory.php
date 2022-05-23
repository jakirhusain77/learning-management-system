<?php
namespace Modules\Topic\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignment\Entities\Assignment;
use Modules\Student\Entities\Student;
use Modules\Topic\Entities\TopicDocDetail;

class StudentAssignmentVideoMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Topic\Entities\StudentAssignmentVideoMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id' => Student::factory()->create(),
            'topic_doc_details_id' => TopicDocDetail::factory()->create(),
            'assignment_id' => Assignment::factory()->create(),
            'comment' => $this->faker->paragraph(),
            'rating' => $this->faker->numberBetween(1,10)
        ];
    }
}

