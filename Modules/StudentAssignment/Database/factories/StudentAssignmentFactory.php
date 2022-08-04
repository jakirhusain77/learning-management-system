<?php

namespace Modules\StudentAssignment\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentAssignmentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = StudentAssignment::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'assignment_id' => Assignment::factory(),
            'submission_last_date' => $this->faker->dateTimeThisYear('+1 year'),
            'submit_counter' => $this->faker->numberBetween(0, 10),
            'status' => $this->faker->randomElement([
                StudentAssignment::STATUS_ACTIVE,
                StudentAssignment::STATUS_SUBMITTED,
                StudentAssignment::STATUS_EVALUATED
            ]),
            'number_of_exercises' => $this->faker->numberBetween(1, 10),
            'mandatory' => $this->faker->boolean(90),
            'created_by' => User::factory()
        ];
    }
}
