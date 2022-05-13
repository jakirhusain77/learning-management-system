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

trait CourseAssignmentTrait
{

    /**
     * @return AnonymousResourceCollection
     */
    public function course_faqs(Enrollment $enrollment): mixed
    {
        $faqs = CourseFaq::query()
                ->where('course_id', $enrollment->course_id)
                ->get();
        return $faqs;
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
        $result_listing = DB::table('enrollments')
                        ->join('student_assignments','enrollments.id','student_assignments.enrollment_id')
                        ->join('results','results.assignment_id','student_assignments.id')
                        ->join('users', 'results.evaluator_id', 'users.id')
                        ->join('result_exercise_scores', 'result_exercise_scores.result_id', 'results.id')
                        ->select(
                            'enrollments.id as enrollment_id',
                            'student_assignments.id as student_assignment_id', 
                            'student_assignments.submission_last_date as submission_last_date', 
                            'results.submitted_date as submitted_date', 
                            'users.full_name as evaluator_name', 
                            'users.email as evaluator_email', 
                            'users.phone as evaluator_phone', 
                            'result_exercise_scores.result_id',
                            'results.id',
                            DB::raw('group_concat(result_exercise_scores.obtain_marks) as sum')
                        )
                        ->groupBy('result_exercise_scores.result_id')
                        ->where('enrollments.course_id', $enrollment->course_id)
                        ->where('enrollments.batch_id', $enrollment->batch_id)
                        ->where('enrollments.student_id', auth('student')->user()->id)
                        ->get();
        return $result_listing;
    }

}
