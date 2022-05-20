<?php
namespace Modules\StudentProfile\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;

class KnowAboutLawsikhoStudentAnswerFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = KnowAboutLawsikhoStudentAnswer::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id' => Student::factory(),
            'answer_id' => $this->faker->numberBetween(1, 5)
        ];
    }
}

