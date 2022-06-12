<?php
namespace Modules\AssignmentCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;

class AssignmentCSATFormFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AssignmentCSATForm::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id' => Student::factory(),
            'enrollment_id' => Enrollment::factory(),
            'course_id' => Course::factory()->create(),
            'batch_id' => CourseBatch::factory(),
            'package_id' => Package::factory(),
            'assignment_id' => StudentAssignment::factory(),
            'rating' => $this->faker->numberBetween(1, 5),
            'other' => $this->faker->text(200),
            'comment' => $this->faker->text(120)
        ];
    }
}
