<?php

namespace Modules\StudentFrontendEnrollment\Http\Traits;

use Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Enrollment\Entities\Enrollment;
use Throwable;
use DB;
use Modules\Course\Entities\Course;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\StudentFrontendEnrollment\Http\Resources\CourseResource;
use Modules\StudentFrontendEnrollment\Http\Resources\ResultResource;
use Modules\StudentFrontendEnrollment\Repositories\Interfaces\StudentFrontendEnrollmentRepositoryInterface;

trait CourseAssignmentTrait
{

    private StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo;

    public function __construct(
        StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo
    )
    {
        $this->stdFrnEnrRepo = $stdFrnEnrRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function course_faqs(Enrollment $enrollment): mixed
    {
        return CourseResource::collection( 
            $this->stdFrnEnrRepo->getAllFaqs($enrollment->course_id)
        );
    }

    public function topper_list(Enrollment $enrollment, Course $course)
    {
        $course_topper = Enrollment::query()
                        ->join('students','students.id','enrollments.student_id')
                        ->join('courses','courses.id','enrollments.course_id')
                        ->join('course_batches', 'enrollments.batch_id', 'course_batches.id')
                        ->join('student_assignments','enrollments.id','student_assignments.enrollment_id')
                        ->join('results','results.assignment_id','student_assignments.id')
                        ->join('result_exercise_scores', 'result_exercise_scores.result_id', 'results.id')
                        ->select('enrollments.id as enrollment_id', 'students.full_name as student_name', 'courses.course_name', 'course_batches.batch_date as batch_name', DB::raw('sum(result_exercise_scores.obtain_marks) as sum'), DB::raw('count(result_exercise_scores.obtain_marks) as cnt'), )
                        ->groupBy('enrollments.id')
                        ->where('enrollments.course_id', $enrollment->course_id)
                        ->where('enrollments.batch_id', $enrollment->batch_id)
                        ->get();
        return $course_topper;
    }

    public function result_listing(Enrollment $enrollment)
    {
        return ResultResource::collection( 
            $this->stdFrnEnrRepo->getResult($enrollment->id)
        );
        // $result_listing = DB::table('enrollments')
        //                 ->join('student_assignments','enrollments.id','student_assignments.enrollment_id')
        //                 ->join('results','results.assignment_id','student_assignments.id')
        //                 ->join('users', 'results.evaluator_id', 'users.id')
        //                 ->join('result_exercise_scores', 'result_exercise_scores.result_id', 'results.id')
        //                 ->select(
        //                     'enrollments.id as enrollment_id',
        //                     'student_assignments.id as student_assignment_id', 
        //                     'student_assignments.submission_last_date as submission_last_date', 
        //                     'results.submitted_date as submitted_date', 
        //                     'users.full_name as evaluator_name', 
        //                     'users.email as evaluator_email', 
        //                     'users.phone as evaluator_phone', 
        //                     'result_exercise_scores.result_id',
        //                     'results.id',
        //                     DB::raw('group_concat(result_exercise_scores.obtain_marks) as sum')
        //                 )
        //                 ->groupBy('result_exercise_scores.result_id')
        //                 ->where('enrollments.course_id', $enrollment->course_id)
        //                 ->where('enrollments.batch_id', $enrollment->batch_id)
        //                 ->where('enrollments.student_id', auth('student')->user()->id)
        //                 ->get();
        // $result_listing = Enrollment::query()
        // ->join('students','students.id','enrollments.student_id')
        // ->join('courses','courses.id','enrollments.course_id')
        // ->join('course_batches', 'enrollments.batch_id', 'course_batches.id')
        // ->join('student_assignments','enrollments.id','student_assignments.enrollment_id')
        // ->join('results','results.assignment_id','student_assignments.id')
        // ->join('result_exercise_scores', 'result_exercise_scores.result_id', 'results.id')
        // // ->select('enrollments.id as enrollment_id', 'students.full_name as student_name', 'courses.course_name', 'course_batches.batch_date as batch_name', DB::raw('sum(result_exercise_scores.obtain_marks) as sum'), DB::raw('count(result_exercise_scores.obtain_marks) as cnt'), )
        // // ->select('result_exercise_scores.result_id')
        // ->select('result_exercise_scores.result_id', DB::raw('group_concat(result_exercise_scores.obtain_marks) as sum'))
        // ->groupBy('result_exercise_scores.result_id')
        // ->where('enrollments.course_id', $enrollment->course_id)
        // ->where('enrollments.batch_id', $enrollment->batch_id)
        // ->where('enrollments.student_id', $enrollment->student_id)
        // ->get();
        // return $result_listing;
    }

}
