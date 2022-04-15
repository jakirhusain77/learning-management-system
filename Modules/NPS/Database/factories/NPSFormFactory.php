<?php
namespace Modules\NPS\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSForm;
use Modules\Student\Entities\Student;

class NPSFormFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = NPSForm::class;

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
            'course_id' => Course::factory(),
            'batch_id' => CourseBatch::factory(),
            'survey_type' => "one_month",
            'rating' => $this->faker->numberBetween(1,10),
            'reason'=> 'Y',
        ];
    }
}

