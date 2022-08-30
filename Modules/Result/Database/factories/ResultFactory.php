<?php

namespace Modules\Result\Database\factories;

use App\Models\User;
use Carbon\Carbon;
use DateInterval;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;

class ResultFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Result::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'assignment_id' => ($studentAssignment = StudentAssignment::factory()->create()),
            'student_id' => isset($studentAssignment)
                ? $studentAssignment->enrollment->student_id
                : Student::factory(),
            'evaluator_id' => User::factory(),
            'submitted_date' => ($submitted_data = $this->faker->dateTimeThisMonth()),
            'evaluation_due_date' => Carbon::make($submitted_data)?->addDays(7),
            'evaluation_date' => null,
            'submitted_file' => $this->faker->imageUrl(),
            'waive_marks' => $this->faker->numberBetween(6, 10),
            'latest' => Result::ACTIVE
        ];
    }
}
