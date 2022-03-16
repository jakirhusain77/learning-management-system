<?php

namespace Modules\Enrollment\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;

class EnrollmentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Enrollment::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'course_id' => Course::factory(),
            'enrollment_code' => 'LS-' . $this->faker->unique()->randomNumber(),
            'batch_id' => CourseBatch::factory()->create(),
            'status' => $this->faker->boolean(50),
            'bootcamp_id' => $this->faker->numberBetween(1, 10000),
            'bootcamp_name' => $this->faker->name(),
            'course_activated' => $this->faker->boolean(),
            'enrollment_code_created_at' => $this->faker->dateTime(),
            'course_expiry_date' => $this->faker->dateTime('+1 year'),
            'student_id' => Student::factory(),
            'package_id' => Package::factory(),
            'is_certified' => $this->faker->boolean(80),
            'certified_by' => User::factory(),
            'certified_datetime' => $this->faker->dateTimeBetween('-1 year'),
            'certificate_file' => $this->faker->imageUrl(),
            'is_passing_condition_added' => $this->faker->boolean(),
            'request_for_certificate' => $this->faker->boolean(),
            'current_percent' => $this->faker->numberBetween(1, 100),
            'subjective_passing_percent' => $this->faker->numberBetween(1, 100),
            'written_passing_percent' => $this->faker->numberBetween(1, 100),
            'completed' => $this->faker->boolean(),
            'completed_at' => $this->faker->dateTimeBetween('-1 year'),
            'mcq_completed' => $this->faker->boolean(),
            'mcq_score' => $this->faker->numberBetween(1, 100),
            'created_by' => User::factory()
        ];
    }
}
