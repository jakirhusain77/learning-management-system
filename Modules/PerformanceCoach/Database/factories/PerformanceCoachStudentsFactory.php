<?php

namespace Modules\PerformanceCoach\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;

class PerformanceCoachStudentsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachStudents::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'performance_coach_id' => User::factory(),
            'student_id' => Student::factory(),
            'status' => PerformanceCoachStudents::ACTIVE,
            'created_by' => User::factory(),
            'deleted_by' => User::factory(),
            'last_recently_added_visit' => now()
        ];
    }
}
