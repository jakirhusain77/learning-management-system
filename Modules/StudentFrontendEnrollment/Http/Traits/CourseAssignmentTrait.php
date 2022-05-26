<?php

namespace Modules\StudentFrontendEnrollment\Http\Traits;

use Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Enrollment\Entities\Enrollment;
use Throwable;
use DB;
use Illuminate\Http\Request;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReasonMaping;
use Modules\StudentFrontendEnrollment\Http\Resources\CourseResource;
use Modules\StudentFrontendEnrollment\Http\Resources\GetCalendyResource;
use Modules\StudentFrontendEnrollment\Http\Resources\ResultResource;
use Modules\StudentFrontendEnrollment\Http\Resources\StudentResultResource;
use Modules\StudentFrontendEnrollment\Repositories\Interfaces\StudentFrontendEnrollmentRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;

trait CourseAssignmentTrait
{

    private StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo;
    private CourseRepositoryInterface $courseRepo;
    private UserRepositoryInterface $userRepo;

    public function __construct(
        StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo,
        CourseRepositoryInterface $courseRepo,
        UserRepositoryInterface $userRepo

    )
    {
        $this->stdFrnEnrRepo = $stdFrnEnrRepo;
        $this->courseRepo = $courseRepo;
        $this->userRepo = $userRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function course_faqs(Enrollment $enrollment): mixed
    {
        $data = CourseResource::collection( 
            $this->stdFrnEnrRepo->getAllFaqs($enrollment->course_id)
        );
        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data,
        ];

        if(count($data)<=0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Data not available" ,
            ];
        }
        return $res;
    }

    /**
     * @return mixed
     */
    public function getcalendy(Course $course): mixed
    {
        $data = [];

        $student_coach_id = $this->userRepo->findById($course->student_coach_id)->only(['full_name','calendly_link']);
        
        $student_coach_id['name'] = $student_coach_id['full_name'];
        $student_coach_id['calendlyLink'] = $student_coach_id['calendly_link'];
        unset($student_coach_id['full_name']);
        unset($student_coach_id['calendly_link']);

        $student_coach_id['type'] = 'Coach';
        array_push($data, $student_coach_id);

        $default_evaluator_id = $this->userRepo->findById($course->default_evaluator_id)->only(['full_name','calendly_link']);        
        
        $default_evaluator_id['name'] = $default_evaluator_id['full_name'];
        $default_evaluator_id['calendlyLink'] = $default_evaluator_id['calendly_link'];
        unset($default_evaluator_id['full_name']);
        unset($default_evaluator_id['calendly_link']);

        $default_evaluator_id['type'] = 'Subjective Evaluator';
        array_push($data, $default_evaluator_id);

        $default_written_evaluator_id = $this->userRepo->findById($course->default_written_evaluator_id)->only(['full_name','calendly_link']);        
        
        $default_written_evaluator_id['name'] = $default_written_evaluator_id['full_name'];
        $default_written_evaluator_id['calendlyLink'] = $default_written_evaluator_id['calendly_link'];
        unset($default_written_evaluator_id['full_name']);
        unset($default_written_evaluator_id['calendly_link']);
        
        $default_written_evaluator_id['type'] = 'Writing Evaluator';
        array_push($data, $default_written_evaluator_id);

        $placement_id = $this->userRepo->findById($course->placement_id)->only(['full_name','calendly_link']);        
        
        $placement_id['name'] = $placement_id['full_name'];
        $placement_id['calendlyLink'] = $placement_id['calendly_link'];
        unset($placement_id['full_name']);
        unset($placement_id['calendly_link']);
        
        $placement_id['type'] = 'Placements Team';
        array_push($data, $placement_id);

        $student_writing_coach_id = $this->userRepo->findById($course->student_writing_coach_id)->only(['full_name','calendly_link']);        
        
        $student_writing_coach_id['name'] = $student_writing_coach_id['full_name'];
        $student_writing_coach_id['calendlyLink'] = $student_writing_coach_id['calendly_link'];
        unset($student_writing_coach_id['full_name']);
        unset($student_writing_coach_id['calendly_link']);
        
        $student_writing_coach_id['type'] = 'Writing Coach';
        array_push($data, $student_writing_coach_id);

        $freelance_id = $this->userRepo->findById($course->freelance_id)->only(['full_name','calendly_link']);        
        
        $freelance_id['name'] = $freelance_id['full_name'];
        $freelance_id['calendlyLink'] = $freelance_id['calendly_link'];
        unset($freelance_id['full_name']);
        unset($freelance_id['calendly_link']);
        
        $freelance_id['type'] = 'Freelancing Team';
        array_push($data, $freelance_id);

        return [
            'status' => 1,
            'data' => $data,
            'message' => 'successfull'
        ];
        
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
                        ->select('enrollments.id as enrollment_id', 'students.full_name as fullname', 'students.id as id','students.status as id', 'students.status as status','courses.course_name', 'course_batches.batch_date as batch_name', DB::raw('sum(result_exercise_scores.obtain_marks) as sum'), DB::raw('count(result_exercise_scores.obtain_marks) as cnt'), )
                        ->groupBy('enrollments.id')
                        ->where('enrollments.course_id', $enrollment->course_id)
                        ->where('enrollments.batch_id', $enrollment->batch_id)
                        ->get();
        $res = [
            'status' => 1,
            'error' => null,
            'data' => $course_topper,
        ];

        if(count($course_topper)<=0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Data not available" ,
            ];
        }
        return $res;
    }

    public function result_listing(Enrollment $enrollment)
    {
        $data = StudentResultResource::collection( 
            $this->stdFrnEnrRepo->getResult($enrollment->id)
        );

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data,
        ];

        if(count($data)<=0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "result not found" ,
            ];
        }
        return $res;
    }

    public function submit_evaluation(Request $request)
    {
        DB::transaction(function () use ($request){
            // table => 'evaluator_csat_form'
            $evaluatorcsatform = new EvaluatorCSATForm();
            $evaluatorcsatform->student_id = $request->student_id;
            $evaluatorcsatform->result_id = $request->result_id;
            $evaluatorcsatform->evaluator_id = $request->evaluator_id;
            $evaluatorcsatform->rating = $request->rating;
            $evaluatorcsatform->comment = $request->comment;
            $evaluatorcsatform->status = $request->status;
            $evaluatorcsatform->other_option = $request->other_option ? $request->other_option : null;
            $evaluatorcsatform->save();

            $csat_id = $evaluatorcsatform->id;

            $reason_id = $request->reason_id;
            // $reason_id = explode(",", $request->reason_id);

            for($i=0;$i<count($reason_id);$i++){
                // table => 'evaluator_csat_form_reason_maping'
                $evaluatorcsatformreasonmapping = new EvaluatorCSATFormReasonMaping();
                $evaluatorcsatformreasonmapping->csat_id = $csat_id;
                $evaluatorcsatformreasonmapping->reason_id = $reason_id[$i];
                $evaluatorcsatformreasonmapping->save();
            }
        });

        return apiResponse([], 'Submitted');
    }

}
