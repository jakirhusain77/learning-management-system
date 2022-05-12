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
        $results = $this->studentDashboardRepo->getTopperData($enrollment->id);
        return $results;
        
        $my_result = $this->studentDashboardRepo->getCurrentStudentData($enrollment->id);

        if(!empty($my_result)){
            for($i=0;$i<count($results);$i++){
                if($results[$i]->sum == $my_result->sum){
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
