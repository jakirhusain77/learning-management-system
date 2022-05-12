<?php

namespace Modules\StudentDashboard\Http\Traits;

use Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentDashboard\Http\Resources\CourseForAssignmentSubmissionResource;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentDashboard\Http\Resources\LatestFiveClassResourse;
use Modules\StudentDashboard\Http\Resources\TopperListResource;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use Throwable;
use DB;


trait StudentDashboardTrait
{

    private StudentDashboardRepositoryInterface $studentDashboardRepo;

    public function __construct(StudentDashboardRepositoryInterface $studentDashboardRepo)
    {
        $this->studentDashboardRepo = $studentDashboardRepo;
    }
   
    public function getLatestFivePendingAssignment()
    {
        return LatestAssignmentResource::collection($this->studentDashboardRepo->getPendingAssignmentLatestFive(auth()->user()->id));
    }

    public function getLatestFiveClass()
    {
        return LatestFiveClassResourse::collection($this->studentDashboardRepo->getLatestFiveClass(auth()->user()->id));
    }

    public function coursesForAssignmentSubmission()
    {
        return CourseForAssignmentSubmissionResource::collection($this->studentDashboardRepo->getCourseAssignmentSubmission(auth()->user()->id));
    }

    public function getCoursesListForDropdown()
    {
        return $this->studentDashboardRepo->getCoursesListForDropdown(auth()->user()->id);
    }

    public function check_enrollment(Enrollment $enrollment)
    {
        $enroll = Enrollment::find($enrollment->id);
        if(is_null($enroll)){
            $enroll = null;
        }

        return apiResponse($enroll, 'Enrollment Found', 'success', 200);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function topperlist(Enrollment $enrollment): mixed
    {
        $enroll = Enrollment::find($enrollment->id);
        $results = Enrollment
                    ::query()
                        ->join('students','students.id','enrollments.student_id')
                        ->join('courses','courses.id','enrollments.course_id')
                        ->join('course_batches','course_batches.id','enrollments.batch_id')
                        ->join('student_assignments','enrollments.id','student_assignments.enrollment_id')
                        ->join('results','results.assignment_id','student_assignments.id')
                        ->join('result_exercise_scores','result_exercise_scores.result_id','results.id')
                        ->select('enrollments.id','students.full_name','courses.course_name','course_batches.batch_date',DB::raw('sum(result_exercise_scores.obtain_marks) as sum'))
                        ->groupBy('enrollments.id')
                        ->orderBy('sum', 'DESC')
                        ->where('enrollments.course_id',$enroll->course_id)
                        ->where('enrollments.batch_id',$enroll->batch_id)
                        ->get();

         return $results;


        //  return TopperListResource::collection(
        //     $this->studentDashboardRepo->getTopperData($enrollment)
        //     // Enrollment::where('id', $enrollment->id)->get()
        //     // $enrollment
        // );

        
        // return TopperListResource::collection(
        //     // $this->classRepo->allWithSearch()
        //     Enrollment::where('id', $enrollment->id)->get()
        //     // $enrollment
        // );
        // return $enrollment;
        $enrollments = Enrollment::where('id', $enrollment->id)->get();

        $all = [];
        $data = $enrollments->map(function($enr) use ($all){

            $all_enr = Enrollment::where('course_id', $enr->course_id)->where('batch_id', $enr->batch_id)->get();

            $studnet_assignments = $all_enr->map(function($std_assgn) use ($all){
                
                // get course
                $course = Course::where('id', $std_assgn->course_id)->first();
                array_push($all, ['course' => $course->course_name]);
                // get batch
                $batch = CourseBatch::where('id', $std_assgn->batch_id)->first();
                array_push($all, ['batch' => $batch->batch_date]);

                $std_asn = StudentAssignment::where('enrollment_id', $std_assgn->id)->get();

                // return $std_asn;
                $result = $std_asn->map(function($rsl) use ($all){

                    $rst = Result::where('assignment_id', $rsl->id)->get();

                    $result_excercise_scores = $rst->map(function($res) use ($all){
                        // get student
                        $std = Student::where('id', $res->id)->first();
                        array_push($all, ['student_id' => $std->id]);
                        array_push($all, ['student_name' => $std->full_name]);
                        $res_exe_sco = ResultExerciseScore::where('result_id', $res->id)->get();
                        $total_marks = $res_exe_sco->map(function($tm) use ($all){
                            $to_ma = $tm->obtain_marks;
                            return $to_ma;
                        });
                        $tm = 0;
                        for($i=0;$i<count($total_marks);$i++){
                            $tm += $total_marks[$i];
                        }
                        array_push($all, ['marks' => $tm]);
                        return Arr::flatten($all);
                        // return [
                        //     'marks' => $all->total_marks
                        // ];
                        // return ['a'=>$tm, 'total_marks'=>$all];
                        // return $total_marks;
                        // return $res_exe_sco;
                    });
                    // return Arr::flatten($result_excercise_scores);
                    return $result_excercise_scores;
                });
                // return Arr::flatten($result);
                return $result;
            });
            // return Arr::flatten($studnet_assignments);
            return $studnet_assignments;
        });
        return $data;
        // return $data[0][0][0][0];

        // $courses = $course->map(function($cou){
        //     $course = Course::where('id', $cou->course_id)->select('course_name')->first();

        //     $batch = ClassCourseBatch::where('class_course_mapping_id', $cou->id)->get();
        //     $batches = $batch->map(function($bat){
        //         return CourseBatch::where('id', $bat->batch_id)->select('batch_date')->first();
        //     });

        //     $batch_date = $batches->map(function($bd){
        //         return $bd->batch_date;
        //     });

        //     return [
        //         'course_name' => $course->course_name,
        //         'batch_name' => $batch_date,
        //     ];
        // });
        // return $courses;

        // $en = Enrollment::where('course_id', $enrollments->course_id)->where('batch_id', $enrollments->batch_id)->get();
        // return $en;
        // return TopperListResource::collection(
        //     Enrollment::where('id', $enrollment_id)->get()
        // );
    }

}
