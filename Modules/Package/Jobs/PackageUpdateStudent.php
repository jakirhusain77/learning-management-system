<?php

namespace Modules\Package\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\Course\Entities\Course;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Enrollment\Jobs\PackageEnrollmentStudentAssignments;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Modules\Package\Entities\Package;
use Modules\Package\Events\PackageUpdateStudentCompleted;
use Illuminate\Support\Facades\Log;
use PhpCsFixer\Fixer\ClassNotation\ProtectedToPrivateFixer;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;


class PackageUpdateStudent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $request;
    protected $packageId;
    protected $enrollmentRepo;
    protected  $packageCourseMappingRepo;
    protected $userEmail;


    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(array $request, $packageId, $enrollmentRepo,$packageCourseMappingRepo, $userEmail)
    {
        $this->request = $request;
        $this->packageId = $packageId;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->packageCourseMappingRepo = $packageCourseMappingRepo;
        $this->userEmail = $userEmail;

    }

    /**
     * Execute the job.
     *
     * @return void
     */

     public function handle()
    {
        try {

            $students = Enrollment::select('id', 'course_id', 'package_id', 'student_id')
                ->where('package_id', $this->packageId)
                ->groupBy('student_id')
                ->chunk(50 , function($records){
                    foreach ($records as $student) {
                        foreach ($this->request['courses'] as $course) {
                        // Check Same Course is already added or not
                       if (!Enrollment::where([
                            'course_id' => $course,
                            'package_id' => $this->packageId,
                            'type' => 2,
                            'student_id' => $student->student_id,
                        ])->exists()) {
                            $this->createPackageEnrollments(
                                $this->request,
                                $course,
                                $this->packageId,
                                $student->student_id
                            );
                        }

                    }

                    }

                });

            // sleep  for memory size
            usleep(1000000);
            event(new PackageUpdateStudentCompleted($this->userEmail));

        } catch (\Exception $e) {
            // Handle the exception here, for example, log the error message
            Log::error('An error occurred: ' . $e->getMessage());
        }
    }



    public function createPackageEnrollments(
        $request,
        $courseId,
        $packageId,
        $stduentId
    ): void {

        // get Course passing Criteria
        $pass_criteria = $this->make_passing_criteria($courseId);
        $is_passing_condition_added = $pass_criteria !== 'null' ? 1 : null;

        // Store Enrollments
        $enrollmentData = [
            'course_id' => $courseId,
            'package_id' => $packageId,
            'type' => Enrollment::PACKAGE_ENROLLMENT,
            'student_id' => $stduentId,
            'passing_criteria' => $pass_criteria,
            'is_passing_condition_added' => $is_passing_condition_added,
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $request['updated_by'],
        ];
        $enrollment = $this->enrollmentRepo->create($enrollmentData);

        // Generate Enrollment Code
        $this->enrollmentRepo->update($enrollment->id, [
            'enrollment_code' => $this->generateEnrollmentCodeForPackage(
                $enrollment->id,
                $packageId
            ),
            'enrollment_code_created_at' => now()
        ]);

        PackageEnrollmentStudentAssignments::dispatch(
            $enrollment,
            $request['updated_by']
        );
    }

    /**
     *  @param Course Id
     *  Desc: Get course passing criteria
     */
    public function make_passing_criteria($course_id)
    {
        $course = Course::find($course_id);
        $data = null;

        $courseCriteria = CourseCriteria::query()
            ->where('course_id', $course_id)
            ->first();

        if ($courseCriteria) {
            $data = [
                [
                    'id' => '' . $courseCriteria['id'] . '',
                    'course_id' => '' . $courseCriteria['course_id'] . '',
                    'totalExercise' =>
                    '' . $courseCriteria['minimum_exercises'] . '',
                    'perSubMarks' =>
                    '' . $courseCriteria['each_exercises_marks'] . '',
                    'subjectiveTotalMark' =>
                    '' .
                        $courseCriteria['minimum_exercises'] *
                        $courseCriteria['each_exercises_marks'] .
                        '',
                    'minSubjectiveAssignment' =>
                    '' .
                        ceil(
                            ($courseCriteria['minimum_exercises'] *
                                $courseCriteria['min_attempt_exercises_percent']) /
                                100
                        ) .
                        '',
                    'minSubjectiveAssignmentPercent' =>
                    '' .
                        $courseCriteria['min_attempt_exercises_percent'] .
                        '',
                    'totalWrittenAssignment' =>
                    '' . $courseCriteria['no_writing_assignments'] . '',
                    'perWriMarkrs' =>
                    '' . $courseCriteria['writing_assignments_marks'] . '',
                    'writtenTotalMarks' =>
                    '' .
                        $courseCriteria['no_writing_assignments'] *
                        $courseCriteria['writing_assignments_marks'] .
                        '',
                    'lms_mcq' => '' . $courseCriteria['lms_mcq'] . '',
                    'minTotalPassPercent' =>
                    '' . $courseCriteria['pass_marks_needed_percent'] . '',
                    'wittenPassPercent' =>
                    '' . $courseCriteria['pass_marks_needed_percent'] . '',
                    'subjectivePassPercent' =>
                    '' . $courseCriteria['pass_marks_needed_percent'] . '',
                    'pass_marks_needed' =>
                    '' . $courseCriteria['pass_marks_needed'] . '',
                    'totalMarks' => '' . $courseCriteria['total_marks'] . '',
                    'subTotalMarksForPass' =>
                    '' .
                        ($courseCriteria['minimum_exercises'] *
                            $courseCriteria['each_exercises_marks'] *
                            $courseCriteria['min_attempt_exercises_percent']) /
                        100 .
                        '',
                    'added_date' => $courseCriteria['created_at'],
                    'modified_date' => $courseCriteria['updated_at']
                ]
            ];
        } elseif ($course->course_category_id) {
            $fetchCourseCategoryCriteria = CourseCategoryCriteria::query()
                ->where('category_id', $course->course_category_id)
                ->first();
            if ($fetchCourseCategoryCriteria) {
                $data = [
                    [
                        'id' => '' . $fetchCourseCategoryCriteria['id'] . '',
                        'category_id' =>
                        '' .
                            $fetchCourseCategoryCriteria['category_id'] .
                            '',
                        'totalExercise' =>
                        '' .
                            $fetchCourseCategoryCriteria['minimum_exercises'] .
                            '',
                        'perSubMarks' =>
                        '' .
                            $fetchCourseCategoryCriteria['each_exercises_marks'] .
                            '',
                        'subjectiveTotalMark' =>
                        '' .
                            $fetchCourseCategoryCriteria['minimum_exercises'] *
                            $fetchCourseCategoryCriteria['each_exercises_marks'] .
                            '',
                        'minSubjectiveAssignment' =>
                        '' .
                            ceil(
                                ($fetchCourseCategoryCriteria['minimum_exercises'] *
                                    $fetchCourseCategoryCriteria['min_attempt_exercises_percent']) /
                                    100
                            ) .
                            '',
                        'minSubjectiveAssignmentPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['min_attempt_exercises_percent'] .
                            '',
                        'totalWrittenAssignment' =>
                        '' .
                            $fetchCourseCategoryCriteria['no_writing_assignments'] .
                            '',
                        'perWriMarkrs' =>
                        '' .
                            $fetchCourseCategoryCriteria['writing_assignments_marks'] .
                            '',
                        'writtenTotalMarks' =>
                        '' .
                            $fetchCourseCategoryCriteria['no_writing_assignments'] *
                            $fetchCourseCategoryCriteria['writing_assignments_marks'] .
                            '',
                        'lms_mcq' =>
                        '' . $fetchCourseCategoryCriteria['lms_mcq'] . '',
                        'minTotalPassPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed_percent'] .
                            '',
                        'wittenPassPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed_percent'] .
                            '',
                        'subjectivePassPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed_percent'] .
                            '',
                        'pass_marks_needed' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed'] .
                            '',
                        'totalMarks' =>
                        '' .
                            $fetchCourseCategoryCriteria['total_marks'] .
                            '',
                        'subTotalMarksForPass' =>
                        '' .
                            ($fetchCourseCategoryCriteria['minimum_exercises'] *
                                $fetchCourseCategoryCriteria['each_exercises_marks'] *
                                $fetchCourseCategoryCriteria['min_attempt_exercises_percent']) /
                            100 .
                            '',
                        'added_date' =>
                        $fetchCourseCategoryCriteria['created_at'],
                        'modified_date' =>
                        $fetchCourseCategoryCriteria['updated_at']
                    ]
                ];
            }
        }

        return json_encode($data);
    }

    /**
     * @param int $enrollmentId
     * @param int $packageId
     * @return string
     */
    public function generateEnrollmentCodeForPackage(
        int $enrollmentId,
        int $packageId
    ): string {
        $package = Package::query()->find($packageId);

        $packageCode =
            collect(explode(' ', ucwords($package->name)))
            ->map(function ($word) {
                return substr($word, 0, 1);
            })
            ->implode('') . 'P';
        return 'LS/' . $packageCode . '/' . $enrollmentId;
    }
}
