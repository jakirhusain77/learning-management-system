<?php

namespace Modules\StudentDashboard\Http\Traits;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentDashboard\Http\Resources\CourseForAssignmentSubmissionResource;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Http\Resources\NPSSurveyResource;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;
use Modules\StudentDashboard\Http\Resources\DropDownCourseResourse;
use Modules\StudentDashboard\Http\Resources\LatestThreeClassResourse;
use Modules\StudentDashboard\Http\Resources\PackageCourseCountResource;
use Modules\StudentDashboard\Http\Resources\TopperListResource;
use Modules\Result\Entities\ResultExerciseScore;

trait StudentDashboardTrait
{
    private StudentDashboardRepositoryInterface $studentDashboardRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private NPSFormRepositoryInterface $NPSFormRepo;
    private NPSFormReasonRepositoryInterface $NPSFormReasonRepo;

    public function __construct(
        StudentDashboardRepositoryInterface $studentDashboardRepo,
        EnrollmentRepositoryInterface $enrollmentRepo,
        NPSFormRepositoryInterface $NPSFormRepo,
        NPSFormReasonRepositoryInterface $NPSFormReasonRepo
    ) {
        $this->studentDashboardRepo = $studentDashboardRepo;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->NPSFormRepo = $NPSFormRepo;
        $this->NPSFormReasonRepo = $NPSFormReasonRepo;
    }

    public function getLatestFivePendingAssignment()
    {
        $data = LatestAssignmentResource::collection(
            $this->studentDashboardRepo->getPendingAssignmentLatestFive(
                auth()->user()->id
            )
        );

        $res = [
            'status' => 1,
            'data' =>$data,
            'error' => null
        ];
        if(count($data) <= 0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Some error occured" 
            ];
        }
        return $res;
    }

    public function getLatestThreeClass()
    {
        // return LatestThreeClassResourse::collection(
        //     $this->studentDashboardRepo->getLatestFiveClass(auth()->user()->id)
        // );

        $data =LatestThreeClassResourse::collection(
            $this->studentDashboardRepo->getLatestFiveClass(auth()->user()->id)
        );

        $res = [
            'status' => 1,
            'data' => $data,
            'error' => null
        ];
        if(count($data) <= 0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "class not found" 
            ];
        }
        return $res;
    }

    public function coursesForAssignmentSubmission()
    {

        $data =CourseForAssignmentSubmissionResource::collection(
            $this->studentDashboardRepo->getCourseAssignmentSubmission(
                auth()->user()->id
            )
            );
        $res = [
            'status' => 1,
            'data' => $data,
            'error' => null
        ];

        if(count($data) <= 0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Assignment not found" 
            ];
        }
        return $res;
    }

    public function getCoursesListForDropdown()
    {
        return DropDownCourseResourse::collection($this->studentDashboardRepo->getCoursesListForDropdown(
            auth()->user()->id
        ));
    }

    public function getPackageNameWithCourseCount()
    {
       return  $data = PackageCourseCountResource::collection($this->studentDashboardRepo->getPackageNameWithCourseCount(auth()->user()->id));
         return count($data);
    }

    /**
     * @param Enrollment $enrollment
     * Display a listing of the resource.
     * @return mixed
     */
    public function getSurveyData(Enrollment $enrollment): mixed
    {
        $surveyData = NPSSurveyResource::make($enrollment);

        if (isset($surveyData->passing_criteria)) {
            $criteria = json_decode($surveyData->passing_criteria, true);
            if (
                isset($criteria[0]['lms_mcq']) &&
                $criteria[0]['lms_mcq'] == 'Y'
            ) {
                $mcqVaild = 'Y';
            } else {
                $mcqVaild = 'N';
            }
        } else {
            $mcqVaild = 'Y';
        }

        $npsCountOneMonth = $this->NPSFormRepo->getNPSData(
            $enrollment->id,
            NPSForm::SURVEY_TYPE_1
        );
        $npsCountComplete = $this->NPSFormRepo->getNPSData(
            $enrollment->id,
            NPSForm::SURVEY_TYPE_2
        );

        $allreasons = $this->NPSFormReasonRepo->allWithOutPagination();

        if (
            $surveyData->enrollment_code_created_at &&
            strtotime($surveyData->enrollment_code_created_at) <
                strtotime('-30 days') &&
            $npsCountOneMonth == 0
        ) {
            return apiResponse([
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_1,
                'name' => $surveyData->student->full_name,
                'email' => $surveyData->student->email,
                'course_name' => $surveyData->course->course_name ?? '',
                'batch_name' => $surveyData->batch->batch_date ?? '',
                'course_id' => $surveyData->course->id ?? '',
                'batch_id' => $surveyData->batch->id ?? '',
                'enrollment_Id' => $surveyData->id ?? '',
                'resones' => $allreasons,
                'message' => ''
            ]);
        }

        if (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 1 &&
            $mcqVaild == 'Y' &&
            $npsCountComplete == 0
        ) {
            return apiResponse([
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_2,
                'name' => $surveyData->student->full_name,
                'email' => $surveyData->student->email,
                'course_name' => $surveyData->course->course_name ?? '',
                'batch_name' => $surveyData->batch->batch_date ?? '',
                'course_id' => $surveyData->course->id ?? '',
                'batch_id' => $surveyData->batch->id ?? '',
                'enrollment_Id' => $surveyData->id ?? '',
                'resones' => $allreasons,
                'message' => ''
            ]);
        }

        if (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 0 &&
            $mcqVaild == 'N' &&
            $npsCountComplete == 0
        ) {
            return apiResponse([
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_2,
                'name' => $surveyData->student->full_name,
                'email' => $surveyData->student->email,
                'course_name' => $surveyData->course->course_name ?? '',
                'batch_name' => $surveyData->batch->batch_date ?? '',
                'course_id' => $surveyData->course->id ?? '',
                'batch_id' => $surveyData->batch->id ?? '',
                'enrollment_Id' => $surveyData->id ?? '',
                'resones' => $allreasons,
                'message' => ''
            ]);
        }

        return apiResponse([
            'status' => 1,
            'message' => 'survey Not needed '
        ]);
    }

    public function check_enrollment(Enrollment $enrollment)
    {
        $enroll = Enrollment::find($enrollment->id);
        if (is_null($enroll)) {
            $enroll = null;
        }

        return apiResponse($enroll, 'Enrollment Found', 'success', 200);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function topperlist(Enrollment $enrollment): mixed
    {
        $results = TopperListResource::collection(
            $this->studentDashboardRepo->getTopperData($enrollment->id)
        );
        
        $my_result = $this->studentDashboardRepo->getCurrentStudentData($enrollment->id);

        $total_sum = [];
        foreach($results as $r){
            $sum = ResultExerciseScore::where('result_id', $r->id)->get();
            $sum_count = 0;
            foreach($sum as $s){
                $sum_count += $s->obtain_marks;
            }
            array_push($total_sum, $sum_count);
        }

        $pos = 1;
        if(!empty($my_result)){
            // return $results[1]->student_id;
            for($i=0;$i<count($total_sum);$i++){
                if($total_sum[$i] > $my_result->sum){
                    $pos = $i + 1;
                }
            }
        } else{
            $pos = null;
        }
        
        return [
            'students' => $results,
            'my_pos'   => $pos
        ];
    }

    public function topperlist_logged_student()
    {
        $enrollment = Enrollment::where('student_id', auth('student')->user()->id)->first();
        if(empty($enrollment)){
            return apiResponse("No Enrollment Found For this Student");
        }
        $results = TopperListResource::collection(
            $this->studentDashboardRepo->getTopperData($enrollment->id)
        );
        
        $my_result = $this->studentDashboardRepo->getCurrentStudentData($enrollment->id);

        $total_sum = [];
        foreach($results as $r){
            $sum = ResultExerciseScore::where('result_id', $r->id)->get();
            $sum_count = 0;
            foreach($sum as $s){
                $sum_count += $s->obtain_marks;
            }
            array_push($total_sum, $sum_count);
        }

        $pos = 1;
        if(!empty($my_result)){
            // return $results[1]->student_id;
            for($i=0;$i<count($total_sum);$i++){
                if($total_sum[$i] > $my_result->sum){
                    $pos = $i + 1;
                }
            }
        } else{
            $pos = null;
        }
        
        return [
            'students' => $results,
            'my_pos'   => $pos
        ];
    }
}
