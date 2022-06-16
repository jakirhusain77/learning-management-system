<?php

namespace Modules\Topic\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignment\Entities\Assignment;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\TopicDocDetail;

class StudentAssignmentVideoMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = StudentAssignmentVideoMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id' => Student::factory(),
            'topic_doc_details_id' => TopicDocDetail::factory(),
            'assignment_id' => StudentAssignment::factory(),
            'comment' => $this->faker->paragraph(),
            'rating' => $this->faker->numberBetween(1, 10)
        ];
    }
}
