<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Student::factory()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(3)
            ->create(['enrollment_form_filled_at' => now()->subDays(5)]);
        Student::factory()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(4)]);
        Student::factory()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(3)]);
        Student::factory()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(2)]);
        Student::factory()
            ->count(2)
            ->create([
                'full_name' => 'test user'
            ])
            ->each(function ($student) {
                $this->courseEnrollments($student->id, [
                    'bootcamp_id' => null,
                    'bootcamp_name' => null,
                    'package_id' => null,
                    'student_id' => $student->id
                ]);

                $this->courseEnrollments($student->id, [
                    'bootcamp_id' => null,
                    'bootcamp_name' => null,
                    'package_id' => null,
                    'student_id' => $student->id
                ]);
                // 2

                $this->bootcampEnrollments($student->id, [
                    'package_id' => null,
                    'student_id' => $student->id
                ]);
                $this->bootcampEnrollments($student->id, [
                    'package_id' => null,
                    'student_id' => $student->id
                ]);
                // 3
                $this->packageEnrollments($student->id, [
                    'batch_id' => null,
                    'bootcamp_id' => null,
                    'bootcamp_name' => null,
                    'student_id' => $student->id
                ]);
                $this->packageEnrollments($student->id, [
                    'batch_id' => null,
                    'bootcamp_id' => null,
                    'bootcamp_name' => null,
                    'student_id' => $student->id
                ]);
            });

        Student::factory()->create([
            'full_name' => 'Umair',
            'email' => 'student@test.com'
        ]);

        Student::factory()
            ->has(
                Enrollment::factory()
                    ->count(20)
                    ->state([
                        'batch_id' => null,
                        'bootcamp_id' => null,
                        'type' => Enrollment::PACKAGE_ENROLLMENT,
                        'bootcamp_name' => null
                    ]),
                'enrollments'
            )
            ->create();

        Student::factory()
            ->has(
                Enrollment::factory()
                    ->count(10)
                    ->state([
                        'package_id' => null,
                        'type' => Enrollment::BOOTCAMP_ENROLLMENT
                    ]),
                'enrollments'
            )
            ->create();
    }

    public function courseEnrollments($studentId, array $enrollmentData)
    {
        $enrollment = $this->enrollmentFactory($enrollmentData);

        $studentAssignment = $this->studentAssignmentFactory([
            'enrollment_id' => $enrollment->id
        ]);

        $result = Result::factory()->create([
            'waive_marks' => null,
            'student_id' => $studentId,
            'assignment_id' => $studentAssignment->id
        ]);
        ResultExerciseScore::factory()
            ->count($studentAssignment->number_of_exercises)
            ->create(['result_id' => $result->id]);
    }

    public function enrollmentFactory($columns)
    {
        return Enrollment::factory()->create($columns);
    }

    public function studentAssignmentFactory($columns)
    {
        return StudentAssignment::factory()->create($columns);
    }

    public function bootcampEnrollments($studentId, array $enrollmentData)
    {
        $enrollment = $this->enrollmentFactory($enrollmentData);

        $studentAssignment = $this->studentAssignmentFactory([
            'enrollment_id' => $enrollment->id
        ]);

        $result = Result::factory()->create([
            'student_id' => $studentId,
            'assignment_id' => $studentAssignment->id
        ]);
        ResultExerciseScore::factory()
            ->count($studentAssignment->number_of_exercises)
            ->create(['result_id' => $result->id]);
    }

    public function packageEnrollments($studentId, array $enrollmentData)
    {
        $enrollment = $this->enrollmentFactory($enrollmentData);

        $studentAssignment = $this->studentAssignmentFactory([
            'enrollment_id' => $enrollment->id
        ]);

        $result = Result::factory()->create([
            'student_id' => $studentId,
            'assignment_id' => $studentAssignment->id
        ]);
        ResultExerciseScore::factory()
            ->count($studentAssignment->number_of_exercises)
            ->create(['result_id' => $result->id]);
    }

    public function resultFactory($columns)
    {
        return Result::factory()->create($columns);
    }
}
