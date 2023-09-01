<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Course\Entities\Course;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Package\Entities\Package;
use Modules\Enrollment\Jobs\PackageEnrollmentStudentAssignments;
use Symfony\Component\Console\Input\InputArgument;

class PackageStudentUpdateEnrollment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'package:PackageStudentUpdateEnrollment';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update all student enrollments with latest courses';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(private PackageCourseMappingRepositoryInterface $packageCourseMappingRepo, private EnrollmentRepositoryInterface $enrollmentRepo)
    {
        parent::__construct();
    }

    /**
     *  Add parameters
     */
    protected function configure()
    {
        $this->addArgument('student_id', InputArgument::REQUIRED, 'Student Ids with comma seperate');
        $this->addArgument('package_id', InputArgument::REQUIRED, 'Student Ids with comma seperate');
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {

        $student_id = $this->argument('student_id');
        $package_id = $this->argument('package_id');
        //$studentIds = [ 2900 ];
        $studentIds = explode(",", $student_id);

        foreach ($studentIds as $id) {

            // Build Request Object
            $request = [
                'package_id' => $package_id,
                'created_by' => 185,
                'student_id' => $id,
                'ls_order_id' => null,
            ];

            // Get All Courses
            $packageCourses = $this->packageCourseMappingRepo->coursesWithSpecificPackage(
                $request['package_id']
            );

            // Create Course Enrollments
            foreach ($packageCourses as $course) {
                // Check Same Course is already added or not
                $enrollments = Enrollment::where([
                    'course_id' => $course->course_id,
                    'package_id' => $request['package_id'],
                    'type' => 2,
                    'student_id' => $id,
                ])->count();

                if (!$enrollments) {
                    // $this->createPackageEnrollment(
                    //     $request,
                    //     $course->course_id,
                    //     $request['package_id']
                    // );
                    \Log::info("Need to add: " . $course->course_id);
                } else {
                    \Log::info("Already added: " . $course->course_id);
                }
            }
        }
        return 0;
    }

    public function createPackageEnrollment(
        $request,
        $courseId,
        $packageId
    ): void {

        // get Course passing Criteria
        $pass_criteria = $this->make_passing_criteria($courseId);
        $is_passing_condition_added = $pass_criteria !== 'null' ? 1 : null;

        // Store Enrollments
        $enrollment = $this->enrollmentRepo->create([
            'course_id' => $courseId,
            'package_id' => $packageId,
            'type' => Enrollment::PACKAGE_ENROLLMENT,
            'student_id' => $request['student_id'],
            'ls_order_id' => $request['ls_order_id'] ?? null,
            'passing_criteria' => $pass_criteria,
            'is_passing_condition_added' => $is_passing_condition_added,
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            // 'country_id' =>$request['country_id'],
            'created_by' => $request['created_by']
        ]);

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
            $request['created_by']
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
