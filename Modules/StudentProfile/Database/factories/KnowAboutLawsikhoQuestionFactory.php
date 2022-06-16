<?php
namespace Modules\StudentProfile\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;

class KnowAboutLawsikhoQuestionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = KnowAboutLawsikhoQuestion::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            // 'student_id'    => Student::factory(),
            // 'enrollment_id' => Enrollment::factory(),
            // 'course_id'     => Course::factory(),
            // 'batch_id'      => CourseBatch::factory(),
            // 'survey_type'   => $this->faker->randomElement([
            //                         NPSForm::SURVEY_TYPE_1,
            //                         NPSForm::SURVEY_TYPE_2
            //                     ]),
            // 'rating'        => $this->faker->numberBetween(0, 10),
            // 'reason'        => $this->faker->text(200),
            // 'experience'    => $this->faker->text(120),
            // 'suggestions'   => $this->faker->text(80),
        ];
    }
}

