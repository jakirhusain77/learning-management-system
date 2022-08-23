<?php

namespace Modules\AssignmentSendingLog\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;

class AssignmentLogMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AssignmentLogMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'assignment_log_id' => AssignmentLog::factory(),
            'assignment_id' => StudentAssignment::factory(),
            'enrollment_id' => Enrollment::factory(),
            'student_id' => Student::factory(),
            'student_name' => $this->faker->name(),
            'student_email' => $this->faker->email(),
            'sent_status' => $this->faker->randomElement([
                AssignmentLog::SENT,
                AssignmentLog::NOT_SENT
            ]),
            'assignment_type' => $this->faker->randomElement([
                Assignment::TYPE_WRITTEN,
                Assignment::TYPE_SUBJECTIVE
            ])
        ];
    }
}
