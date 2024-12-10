<?php

namespace Modules\StudentDashboard\Http\Traits;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentDashboard\Http\Resources\CourseForAssignmentSubmissionResource;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Http\Resources\NPSSurveyResource;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;
use Modules\StudentDashboard\Http\Resources\DropDownCourseResourse;
use Modules\StudentDashboard\Http\Resources\LatestThreeClassResourse;
use Modules\StudentDashboard\Http\Resources\PackageCourseCountResource;
use Modules\StudentDashboard\Http\Resources\TopperListResource;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Requests\StoreNPSRequest;
use Modules\StudentDashboard\Http\Resources\CourseForClassResourse;
use Modules\StudentMyCourses\Http\Resources\AssignmentsDetailsResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Modules\StudentDashboard\Http\Resources\StudentBootcampResource as ResourcesStudentBootcampResource;
use Modules\StudentDashboard\Http\Resources\StudentBootcampResource;
use Modules\StudentDashboard\Http\Resources\StudentCourseResource;
use Modules\StudentDashboard\Http\Resources\StudentPackageResource;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentBootcampResource;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentPackagesResource;
use Illuminate\Http\Request;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Package\Entities\Package;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyComment;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Facades\Http; 
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\StudentDashboard\Jobs\UpdateSequenceId;

trait StudentDashboardTrait
{
    private StudentDashboardRepositoryInterface $studentDashboardRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private NPSFormRepositoryInterface $NPSFormRepo;
    private NPSFormReasonRepositoryInterface $NPSFormReasonRepo;
    private NPSFormReasonMapinRepositoryInterface $NPSFormReasonMappingRepo;

    public function __construct(
        StudentDashboardRepositoryInterface $studentDashboardRepo,
        EnrollmentRepositoryInterface $enrollmentRepo,
        NPSFormRepositoryInterface $NPSFormRepo,
        NPSFormReasonRepositoryInterface $NPSFormReasonRepo,
        NPSFormReasonMapinRepositoryInterface $NPSFormReasonMappingRepo
    ) {
        $this->studentDashboardRepo = $studentDashboardRepo;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->NPSFormRepo = $NPSFormRepo;
        $this->NPSFormReasonRepo = $NPSFormReasonRepo;
        $this->NPSFormReasonMappingRepo = $NPSFormReasonMappingRepo;
    }

    public function getLatestFivePendingAssignment()
    {
        $data = AssignmentsDetailsResource::collection(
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

    public function coursesForClass()
    {

        $data =CourseForClassResourse::collection(
            $this->studentDashboardRepo->getCourseForClass(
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
                'error'=> "no Course Found" 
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

        // return $surveyData;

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

        // get assignment created_at data for checking
        $assignment_created_at = StudentAssignment::where('enrollment_id', $surveyData->id)->first();

        // return $assignment_created_at;

        if($assignment_created_at){
            if (
                $assignment_created_at->created_at &&
                strtotime($assignment_created_at->created_at) <
                    strtotime('-30 days') &&
                $npsCountOneMonth == 0
            ) {
    
                return   [
                        'status' => 1,
                        'survey_status' => NPSForm::SURVEY_TYPE_1,
                        'name' => $surveyData->student->full_name,
                        'Email' => $surveyData->student->email,
                        'courseName' => $surveyData->course->course_name ?? '',
                        'batchName' => $surveyData->batch->batch_date ?? '',
                        'message'=> "",
                        'course_id' => $surveyData->course->id ?? '',
                        'batch_id' => $surveyData->batch->id ?? '',
                        'enrollId' => $surveyData->id ?? '',
                        'resones' => $allreasons,
                ];
            }
        }

        if (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 1 &&
            $mcqVaild == 'Y' &&
            $npsCountComplete == 0
        ) {

            return    [
                    'status' => 1,
                    'survey_status' => NPSForm::SURVEY_TYPE_2,
                    'name' => $surveyData->student->full_name,
                    'Email' => $surveyData->student->email,
                    'courseName' => $surveyData->course->course_name ?? '',
                    'batchName' => $surveyData->batch->batch_date ?? '',
                    'message'=> "",
                    'course_id' => $surveyData->course->id ?? '',
                    'batch_id' => $surveyData->batch->id ?? '',
                    'enrollId' => $surveyData->id ?? '',
                    'resones' => $allreasons,
            ];
        }

        if (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 0 &&
            $mcqVaild == 'N' &&
            $npsCountComplete == 0
        ) {
        return    [            
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_2,
                'name' => $surveyData->student->full_name,
                'Email' => $surveyData->student->email,
                'courseName' => $surveyData->course->course_name ?? '',
                'batchName' => $surveyData->batch->batch_date ?? '',
                'message'=> "",
                'course_id' => $surveyData->course->id ?? '',
                'batch_id' => $surveyData->batch->id ?? '',
                'enrollId' => $surveyData->id ?? '',
                'resones' => $allreasons,
            ];
        }

        return    [
            'status' => 1,
            'data' => [],
            'error' => 'survey Not needed '
        ];
    }

    // /**
    //  * @param Enrollment $enrollment
    //  * Display a listing of the resource.
    //  * @return mixed
    // */
    // public function getSurveyData(Enrollment $enrollment): mixed
    // {
    //     return $enrollment;
    // }


    /**
     * @return mixed
     */
    public function storeNPS(
    ): mixed {

        $input = json_decode(file_get_contents('php://input'), true);

        // return $input;

        $npsData =DB::transaction(function () use ($input) {
            if($input['rating'] > 8){
                $nps = $this->NPSFormRepo->create([
                    'student_id' => auth()->user()->id, 
                    'enrollment_id' => $input['enrollId'] ,
                    'course_id' => $input['courseId'] ,
                    'batch_id' => $input['batchId'] ,
                    'survey_type' => $input['surveyType'],
                    'rating' => $input['rating'],
                    'suggestions' => $input['answer'],
                    'reason' => 'N'         
                    
                ]);
            } elseif($input['rating'] > 6) {
                $nps = $this->NPSFormRepo->create([
                    'student_id' => auth()->user()->id, 
                    'enrollment_id' => $input['enrollId'] ,
                    'course_id' => $input['courseId'] ,
                    'batch_id' => $input['batchId'] ,
                    'survey_type' => $input['surveyType'],
                    'rating' => $input['rating'],
                    'experience' => $input['answer'],
                    'reason' => 'N'         
                    
                ]);
            } else {
                $nps = $this->NPSFormRepo->create([
                    'student_id' => auth()->user()->id,  
                    'enrollment_id' => $input['enrollId'] ,
                    'course_id' => $input['courseId'] ,
                    'batch_id' => $input['batchId'] ,
                    'survey_type' => $input['surveyType'],
                    'rating' => $input['rating'],
                    'experience' => $input['answer'],
                    'reason' => 'Y'         
                    
                ]);
            }

            foreach($input['reason'] as $val){
                    $NPSReasonMaping = $this->NPSFormReasonMappingRepo->create([
                        'nps_id' => $nps->id,
                        'reason_id' => $val
                    ]) ;
            }

            return $nps;
        });

        if(isset($npsData->id)){
            return [
                "status" => 1,
            ];
        } 
        return [
            "status" => 1,
            'error' => "Some error occurred"
        ];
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
        $results = $this->studentDashboardRepo->getTopperData($enrollment->id, $enrollment->course_id, $enrollment->batch_id);
        if(count($results) > 0){
            $list = [];
            $completed_list = [];
            $pos = 1;
            $count = [];
            
            for($i=0;$i<count($results);$i++){
                $result = ResultExerciseScore::where('result_id', $results[$i]->id)->count();
                if($result != 0){
                    array_push($count, $result);
                    $sum = ResultExerciseScore::where('result_id', $results[$i]->id)->sum('obtain_marks');
                    $course = Course::query()
                            ->whereRelation(
                                'enrollments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'studentAssignments',
                                    fn(Builder $builder) => $builder->whereRelation(
                                        'results',
                                        fn(Builder $builder) => $builder->where(
                                            'assignment_id',
                                            $results[$i]->assignment_id
                                        )
                                    )
                                )
                            )
                            ->first();
                    $batch = CourseBatch::query()
                        ->whereRelation(
                            'enrollments',
                            fn(Builder $builder) => $builder->whereRelation(
                                'studentAssignments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'assignment_id',
                                        $results[$i]->assignment_id
                                    )
                                )
                            )
                        )
                        ->first();
                    $student = Student::query()
                        ->whereRelation(
                            'enrollments',
                            fn(Builder $builder) => $builder->whereRelation(
                                'studentAssignments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'assignment_id',
                                        $results[$i]->assignment_id
                                    )
                                )
                            )
                        )
                        ->first();
                    // $count_details = [];
                    // $check_already_taken = [];
                    // for($j=0;$j<count($count);$j++){
                    //     if($count[$j] === $result){
                    //         $details = [
                    //             'cnt' => $result,
                    //             'sum' => $sum,
                    //             'course_name' => $course->course_name,
                    //             'batch_name' => $batch->batch_date,
                    //             'fullname' => $student->full_name,
                    //             'status' => 'A' // static, have to change after discussion
                    //         ];
                    //         // $result = $count[$j];
                    //         array_push($count_details, $details);
                    //         array_push($check_already_taken, $result);
                    //         // $result = $count[$j];
                    //         $list_data = [
                    //             'cnt' => $count[$j],
                    //             'details' => $count_details
                    //         ];
                    //     } else{
                    //         if(!in_array($result, $check_already_taken)){
                    //             array_push($check_already_taken, $result);
                    //             $details = [
                    //                 'cnt' => $result,
                    //                 'sum' => $sum,
                    //                 'course_name' => $course->course_name,
                    //                 'batch_name' => $batch->batch_date,
                    //                 'fullname' => $student->full_name,
                    //                 'status' => 'A' // static, have to change after discussion
                    //             ];
                    //             // $result = $result;
                    //             array_push($count_details, $details);
    
                    //             $list_data = [
                    //                 'cnt' => $result,
                    //                 'details' => $count_details
                    //             ];
                    //         }
                            
    
                            
                    //     }
                    // }
    
                    $details = [
                        'cnt' => $result,
                        'sum' => $sum,
                        'course_name' => $course->course_name,
                        'batch_name' => $batch ? $batch->batch_date : null,
                        'fullname' => $student->full_name,
                        'status' => 'A' // static, have to change after discussion
                    ];
    
                    $list_data = [
                        'cnt' => $result,
                        'details' => [$details]
                    ];
                    // array_push($list, $list_data);
    
    
                    // dump($list);
                    if(count($list)>0){
                        foreach($list as $index => $data){
                            // dump($data);
                            if(array_key_exists('cnt', $data) && $data['cnt'] === $list_data['cnt']){
                                $list[$index] = [
                                    'cnt'  => $data['cnt'], 
                                    'details' => [
                                        $data['details'][0], 
                                        $list_data['details'][0] 
                                    ]
                                ];
                                // dump('Found');
                                break;
                            } else{
                                array_push($list, $list_data);
                                // break;
                                // dump('Not Found');
                            }
                            // if($data['cnt'] != $list_data['cnt']){
                            //     array_push($list, $list_data);
                            //     dump('Not Found');
                            // }
                        }
                    } else{
                        array_push($list, $list_data);
                    }
                    
                    
                   
    
                    // calculation of position
                    $my_result = $this->studentDashboardRepo->getCurrentStudentData($enrollment->id);
                    if(!($my_result)){
                        $my_result = 0;
                        $pos = null;
                    } else{
                        $my_result = (int)$my_result->sum;
                        $sum = (int)$sum;
                        if($sum > $my_result){
                            $pos = $pos + 1;
                        }
                    }
                }
            }
            // dump($count);
            $course_batch = [
                'course_name_id' => $enrollment->course_id,
                'batch_name_id' => $enrollment->batch_id
            ];
    
            // $list_details = [
            //     'cnt' => $cnt,
            //     'details' => ''
            // ];

            

    
            $final_array = [
                $course_batch,
                'list' => collect($list)->sortByDesc('details.sum')->unique('cnt')->values()->all(),
                'studentPositions' => $pos
            ];

            $res = [
                'status' => 1,
                'data' => $final_array,
                'error' => null
            ];
        }
        
        // $cnt = $results->map(function($r) use ($list) {
        //     $result = ResultExerciseScore::where('result_id', $r->id)->count();
        //     array_push($list, $result);
        // });
        // return $list;
        // return $cnt;


        // $total_sum = [];
        // foreach($results as $r){
        //     $sum = ResultExerciseScore::where('result_id', $r->id)->get();
        //     $sum_count = 0;
        //     foreach($sum as $s){
        //         $sum_count += $s->obtain_marks;
        //     }
        //     array_push($total_sum, $sum_count);
        // }

        // $pos = 1;
        // if(!empty($my_result)){
        //     // return $results[1]->student_id;
        //     for($i=0;$i<count($total_sum);$i++){
        //         if($total_sum[$i] > $my_result->sum){
        //             $pos = $i + 1;
        //         }
        //     }
        // } else{
        //     $pos = null;
        // }

        

        if(count($results) <= 0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Toppers Not Available" 
            ];
        }
        return $res;
    }

    public function topperlist_logged_student()
    {
        $enrollment = Enrollment::where('student_id', auth('student')->user()->id)
        ->where('bootcamp_id', null)
        ->where('status',Enrollment::PENDING)
        ->orderBy('id', 'DESC')->first();
        // check if enrollment found for logged in user
        if(empty($enrollment)){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "No Enrollment Found For this Student" 
            ];
            return $res;
        }
        $results = $this->studentDashboardRepo->getTopperData($enrollment->id, $enrollment->course_id, $enrollment->batch_id);
        if(count($results) > 0){
            $list = [];
            $pos = 1;
            $count = [];
            $completed_list = [];

            for($i=0;$i<count($results);$i++){
                $result = ResultExerciseScore::where('result_id', $results[$i]->id)->count();
                if($result != 0){
                    array_push($count, $result);
                    $sum = ResultExerciseScore::where('result_id', $results[$i]->id)->sum('obtain_marks');
                    $course = Course::query()
                            ->whereRelation(
                                'enrollments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'studentAssignments',
                                    fn(Builder $builder) => $builder->whereRelation(
                                        'results',
                                        fn(Builder $builder) => $builder->where(
                                            'assignment_id',
                                            $results[$i]->assignment_id
                                        )
                                    )
                                )
                            )
                            ->first();
                    $batch = CourseBatch::query()
                        ->whereRelation(
                            'enrollments',
                            fn(Builder $builder) => $builder->whereRelation(
                                'studentAssignments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'assignment_id',
                                        $results[$i]->assignment_id
                                    )
                                )
                            )
                        )
                        ->first();
                    $student = Student::query()
                        ->whereRelation(
                            'enrollments',
                            fn(Builder $builder) => $builder->whereRelation(
                                'studentAssignments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'assignment_id',
                                        $results[$i]->assignment_id
                                    )
                                )
                            )
                        )
                        ->first();
    
                    $details = [
                        'cnt' => $result,
                        'sum' => $sum,
                        'course_name' => $course->course_name,
                        'batch_name' => $batch ? $batch->batch_date : null,
                        'fullname' => $student->full_name,
                        'status' => 'A' // static, have to change after discussion
                    ];
                    $list_data = [
                        'cnt' => $result,
                        'details' => [$details]
                    ];
                    // dump($list);
                    if(count($list)>0){
                        foreach($list as $index => $data){
                            // dump($data);
                            if(array_key_exists('cnt', $data) && $data['cnt'] === $list_data['cnt']){
                                $list[$index] = [
                                    'cnt'  => $data['cnt'], 
                                    'details' => [
                                        $data['details'][0], 
                                        $list_data['details'][0] 
                                    ]
                                ];
                                // dump('Found');
                                break;
                            } else{
                                array_push($list, $list_data);
                                // break;
                                // dump('Not Found');
                            }
                            // if($data['cnt'] != $list_data['cnt']){
                            //     array_push($list, $list_data);
                            //     dump('Not Found');
                            // }
                        }
                    } else{
                        array_push($list, $list_data);
                    }
    
                    // calculation of position
                    $my_result = $this->studentDashboardRepo->getCurrentStudentData($enrollment->id);
    
                    if(!($my_result)){
                        $my_result = 0;
                        $pos = null;
                    } else{
                        $my_result = (int)$my_result->sum;
                        $sum = (int)$sum;
                        if($sum > $my_result){
                            $pos = $pos + 1;
                        }
                    }
                }
            }

            $course_batch = [
                'course_name_id' => $enrollment->course_id,
                'batch_name_id' => $enrollment->batch_id
            ];
    
            // $list_details = [
            //     'cnt' => $cnt,
            //     'details' => ''
            // ];

            
            // $list = collect($list)->sortByDesc('details.sum')->all();
    
            $final_array = [
                $course_batch,
                'list' => collect($list)->sortByDesc('details.sum')->unique('cnt')->values()->all(),
                'studentPositions' => $pos
            ];

            // $final_array = array_column($final_array, 'list');
            // array_multisort($final_array, SORT_ASC, $final_array);
            // return $final_array;

            $res = [
                'status' => 1,
                'data' => $final_array,
                'error' => null
            ];
        }

        if(count($results) <= 0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Toppers Not Available" 
            ];
        }
        return $res;
    }
    /**
     * @return JsonResponse
     * This will return all active packages of login student for dashboard journey
     */
    public function studentEnrollments()
    {
        // get all the active courses of login student
        $courses = auth('student')
        ->user()
        ?->enrollments()
        ->where('type', '=', Enrollment::NORMAL_ENROLLMENT)
        ->where('status', '=', Enrollment::ACTIVE)
        // ->where('dashboard_journey_steps' , '!=', null)
        ->select(['id', 'course_id','student_id','dashboard_journey_steps'])
        ->with([
            'course' => function ($query) {
                $query->select(['id', 'course_name']);
            }
        ])
        // ->groupBy(['course_id'])
        ->get();
        
        // get all the active bootcamps of login student
        $bootcamps = auth('student')
            ->user()
            ?->enrollments()
            ->where('type', '=', Enrollment::BOOTCAMP_ENROLLMENT)
            ->where('status', '=', Enrollment::ACTIVE)
            ->where('bootcamp_id', '!=', null)
            // ->where('dashboard_journey_steps' , '!=', null)
            ->select(['id', 'bootcamp_id', 'bootcamp_name', 'student_id','dashboard_journey_steps'])
            ->groupBy(['bootcamp_id'])
            ->get();

        // get all the active packages of login student
        $packages = auth('student')
            ->user()
            ?->enrollments()
            ->where('type', '=', Enrollment::PACKAGE_ENROLLMENT)
            ->where('status', '=', Enrollment::ACTIVE)
            // ->where('dashboard_journey_steps' , '!=', null)
            ->select(['id', 'package_id', 'student_id', 'dashboard_journey_steps'])
            ->with([
                'package' => function ($query) {
                    $query->select(['id', 'name']);
                }
            ])
            ->groupBy(['package_id'])
            ->get();

        return [
            'status' => 'success',
            'courses' => StudentCourseResource::collection(
                $courses
            ),
            'packages' => StudentPackageResource::collection(
                $packages
            ),
            'bootcamps' => StudentBootcampResource::collection(
                $bootcamps
            )
        ];
    }

    
    /**
     * @param Request $request
     * This method will return all the steps with status for perticular enrollment
     */
    public function studentJourneyStpes(Request $request)
    {   
        $validated = $request->validate([
            'enrollmentId' => 'required',
            'type' => 'required|in:course,bootcamp,package',
            'subjectId' => 'required',
        ]);
        $subjectType = $this->getSubjectType($validated['type']);
        
       
        $studentJourneySteps = auth('student')
            ->user()
            ?->enrollments()
            ->where('id', '=', $validated['enrollmentId'])
            ->pluck('dashboard_journey_steps')
            ->first(); // Retrieve the first element directly

        // this will get the completed steps and percentage of steps     
        // Decode the JSON string to a PHP array
         $decodedData = json_decode($studentJourneySteps);
         
         if(!$decodedData){
            return response()->json([
                'status' => 'success',
                'data' => []
            ]);
        }
        $stepStatus = $this->getSubmittedSteps($studentJourneySteps, $validated['subjectId'], auth('student')->user()->id, $validated['type']);

        
        // check if studnet marked any steps or take any action on any steps
        $stepExistInMapping = StudentDashboardJourneyStepsMapping::where('student_id', auth('student')->user()->id)
        ->where('subject_id', $validated['subjectId'])
        ->where('subject_type', $subjectType)
        ->with(['comments' => function ($query) {
            // $query->select('id', 'feedback', 'created_at', 'type', 'step_id')
                $query->where('type', StudentDashboardJourneyComment::FEEDBACK)
                ->orderBy('created_at', 'desc')
                ->get();
        }])
        ->get();
       

        if($stepExistInMapping->isEmpty()){     
        $formatData = $this->stepsFormate($decodedData, null);
        }else{
            $mappedStepIds = $stepExistInMapping->pluck('step_id')->toArray();
            // return  $mappedStepIds;
            foreach ($decodedData as $step) {
                if (in_array($step->id, $mappedStepIds)) {
                    $matchingStep = $stepExistInMapping->where('step_id', $step->id)->first();
                    $step->markStatus = $matchingStep->status;
                    $step->comments = $matchingStep->comments;
                    $step->rating = $matchingStep->rating;
                }
            }
            // return $decodedData;
            $formatData = $this->stepsFormate($decodedData, null); 
        }
        // Filter out steps without substeps
        $formatData  = array_filter($formatData, function($step){
            return isset($step['subSteps']) && !empty($step['subSteps']);

        });

        return response()->json([
            'status' => 'success',
            'data' => array_values($formatData),
            // 'completed' => $stepStatus['completed'],
            'percentage' => $stepStatus['percentage'],
        ]);
    }

    protected function stepsFormate($steps, $parentId)
    {
        $formattedSteps = [];

        foreach ($steps as $step) {
            // Calculate `isDeleted`
            $isDeleted = ($step?->is_hide_for_old ?? 1) == 0 ? 1 : 0;

            if ($step->parent_id === $parentId) {
                $formattedStep = [
                    'id' => $step->id,
                    'title' => $step->title,
                    'description' => isset($step->description) ? $step->description : null,
                ];

                // Process substeps if they exist
                $subSteps = $this->stepsFormate($steps, $step->id);
                if (!empty($subSteps)) {
                    $subStepsStatus = collect($subSteps)->pluck('status');
                    $mainStepStatus = $subStepsStatus->contains(0) ? 0 : 1; // Calculate main step status
                    $formattedStep['status'] = $mainStepStatus;
                    $formattedStep['mark_highlight'] = $mainStepStatus == 0 ? ($step?->mark_highlight ?? 0) : 0;
                    $formattedStep['subSteps'] = $subSteps;
                    $formattedStep['isDeleted'] = $isDeleted;
                } else {
                    $formattedStep['status'] = property_exists($step, 'markStatus') ? $step->markStatus : 0;
                }

                // Filter out steps where `status = 0` and `isDeleted = 1`
                if ($formattedStep['status'] === 0 && $isDeleted === 1) {
                    continue; // Skip this step
                }

                // Add additional properties for substeps or main step
                if ($step->parent_id != null) {
                    $formattedStep['imageUrl'] = $step->image;
                    // $formattedStep['status'] = property_exists($step, 'markStatus') ? $step->markStatus : 0;
                    // $formattedStep['mark_highlight'] = $formattedStep['status'] == 0 ? $step->mark_highlight : 0;
                    $formattedStep['rating'] = property_exists($step, 'rating') ? $step->rating : null;
                    $formattedStep['isDeleted'] = ($step?->is_hide_for_old ?? 1) == 0 ? 1 : 0;

                    // Add comments
                    if (isset($step->comments) && $step->comments->isNotEmpty()) {
                        $latestComment = $step->comments->first();
                        $formattedStep['comment'] = [
                            'id' => $latestComment->id,
                            'feedback' => $latestComment->feedback,
                            'created_at' => $latestComment->created_at,
                            'updated_at' => $latestComment->created_at != $latestComment->updated_at ?
                                $latestComment->updated_at : null
                        ];
                    } else {
                        $formattedStep['comment'] = null;
                    }
                }

                $formattedSteps[] = $formattedStep;
            }
        }

        return $formattedSteps;
    }

    /**
     * @param Request $request
     * @param int $stepId
     * This method will update the status of step
     */
    public function updateStep(Request $request, $stepId, $step = null, $parentSequenceId = null)
    {
        try{

            $subjectType = $this->getSubjectType($request->subjectType);
        
            $mappedStep = StudentDashboardJourneyStepsMapping::firstOrCreate([
                'student_id' => auth('student')->user()->id,
                'subject_id' => $request->subjectId,
                'subject_type' => $subjectType,
                'step_id' => $stepId,
            ]
            , [
                'step_sequence_id' => $step ? $step->sequence_id : null,
                'step_parent_id' => $step ? $step->parent_id : null,
                'step_parent_sequence_id' => $parentSequenceId ?? null,
                'status' => $request->status ?? 0,
                'enrollment_id' => $request->enrollmentId ?? null,
            ]);
            return $mappedStep;

       }catch(Exception $e){
           \Log::error($e->getMessage());
           return response()->json([
            'status' => 'error',
            'message' => 'An error occurred while updating step.'
        ], 500);
       }
    }
    
    /**
     * @param Request $request
     * @param Collection $mappedStep
     * This method will change the status of step
     */
    public function markCompleted(Request $request, $stepId)
    {
        try{

            $isStepExist = $this->checkExistStep($stepId);
            if($isStepExist == false){
                return response()->json([
                    'status' => 'success',
                    'message' => '  Step not found.'
                ], 404);
            }

            // get Step parent and sequence id
            $step = StudentDashboardJourneyStep::find($stepId);

            if($step->parent_id != null){
                $parentStep = StudentDashboardJourneyStep::find($step->parent_id);
                $parentStepSequence = $parentStep->sequence_id;
            }

            $mappedStep = $this->updateStep($request, $stepId, $step, $parentStepSequence);
            $status = StudentDashboardJourneyStepsMapping::COMPLETED;
            // change status 
            $mappedStep->update(['status' => $status]);
            // add activity logs for update status
            $this->addActivityLog($request, $mappedStep->id, 'mark completed');
            
            // dispatch job to update sequence id of parent steps for this student
            UpdateSequenceId::dispatch(auth('student')->user()->id, $request->subjectId, $request->subjectType);

            return response()->json([
                'status' => 'success',
                'message' => 'Step marked as completed successfully.',
            ], 200);
        }catch(Exception $e){
            \Log::error('Error changing status: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating step.'
            ], 500);
        }
    }

    
    /**
     * @param Request $request
     * @param Collection $mappedStep
     * This methode add comments in studentDashboardJourneyComment table
     */
    public function addUpdateFeedback(Request $request, $stepId)
    {
        try{
            $isStepExist = $this->checkExistStep($stepId);
            if($isStepExist == false){
                return response()->json([
                    'status' => 'success',
                    'message' => '  Step not found.'
                ], 404);
            }
            $step = StudentDashboardJourneyStep::find($stepId);
            if($step->parent_id != null){
                $parentStep = StudentDashboardJourneyStep::find($step->parent_id);
                $parentStepSequence = $parentStep->sequence_id;
            }
            
            $mappedStep = $this->updateStep($request, $stepId, $step, $parentStepSequence);
           
            if($request->has('id')){
                $feedback = StudentDashboardJourneyComment::find($request->id);
                if(!$feedback){
                    throw new Exception('Feedback not found');
                }else{
                    $feedback->update([
                        'feedback' => $request->feedback 
                    ]);
                }
                $feedbackType = 'update feedback';

            }else{
                $feedback = new StudentDashboardJourneyComment();
                $feedback->step_mapping_id = $mappedStep->id;
                $feedback->feedback = $request->feedback;
                $feedback->type = StudentDashboardJourneyComment::FEEDBACK;
                $feedback->save();
                $feedbackType = 'add feedback';
            }

            $this->addActivityLog($request, $mappedStep->id, $feedbackType);

            return response()->json([
                'status' => 'success',
                'message' => 'Feedback added to step successfully.',
            ], 200);

        }catch(Exception $e){
            \Log::error('Error adding feedback: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating step.'
            ], 500);
        }
    }

    /**
     * @param Request $request
     * @param int $stepId
     * This method will be used to add rating to step
     */

    public function addRating(Request $request, $stepId)
    {
        try{
            $isStepExist = $this->checkExistStep($stepId);
            if($isStepExist == false){
                return response()->json([
                    'status' => 'success',
                    'message' => '  Step not found.'
                ], 404);
            }
            $step = StudentDashboardJourneyStep::find($stepId);
            if($step->parent_id != null){
                $parentStep = StudentDashboardJourneyStep::find($step->parent_id);
                $parentStepSequence = $parentStep->sequence_id;
            }
            $mappedStep = $this->updateStep($request, $stepId, $step, $parentStepSequence);
            $mappedStep->update([
                'rating' => $request->rating
            ]);
            $this->addActivityLog($request, $mappedStep->id, 'rating');

            return response()->json([
                'status' => 'success',
                'message' => 'Rating added to step successfully.',
            ], 200);

        }catch(Exception $e){
            \Log::error('Error adding feedback: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating step.'
            ], 500);
        }
    }

    /**
     * @param Request $request
     * @param int $stepId
     * This method will be used to mark-uncompleted step with reason
     */

    public function markUncompleted(Request $request, $stepId)
    {
        try{
            $isStepExist = $this->checkExistStep($stepId);
            if($isStepExist == false){
                return response()->json([
                    'status' => 'success',
                    'message' => '  Step not found.'
                ], 404);
            }
            
            $step = StudentDashboardJourneyStep::find($stepId);
            if($step->parent_id != null){
                $parentStep = StudentDashboardJourneyStep::find($step->parent_id);
                $parentStepSequence = $parentStep->sequence_id;
            }
            $mappedStep = $this->updateStep($request, $stepId, $step, $parentStepSequence);

        
            $mappedStep->update([
                'status' => StudentDashboardJourneyStepsMapping::NOT_COMPLETED
            ]);

            $feedback = new StudentDashboardJourneyComment();
            $feedback->step_mapping_id = $mappedStep->id;
            $feedback->feedback = $request->reason;
            $feedback->type = StudentDashboardJourneyComment::REASON;
            $feedback->save();

            $this->addActivityLog($request, $mappedStep->id, 'mark uncompleted');
            
            
            $getAllBiggerStepIds = StudentDashboardJourneyStepsMapping::where('step_id', '>', $mappedStep->step_id)
            ->where('student_id', $mappedStep->student_id)
            ->where('subject_id', $mappedStep->subject_id)
            ->where('subject_type', $mappedStep->subject_type)
            ->where('step_parent_id', '>', $mappedStep->step_parent_id)
            ->where('step_parent_sequence_id', '>', $mappedStep->step_parent_sequence_id)
            ->where('step_sequence_id', '>', $mappedStep->step_sequence_id)
            ->pluck('id');

            // if there are bigger steps are exist then mark uncomplte all of them and add activity log for them

            if($getAllBiggerStepIds){
                $updatedRows = StudentDashboardJourneyStepsMapping::whereIn('id', $getAllBiggerStepIds)
                     ->update(
                        [
                         'status' => StudentDashboardJourneyStepsMapping::NOT_COMPLETED,
                         'rating' => 0
                        ]
                );

                     foreach($getAllBiggerStepIds as $mappedStepId){
                        $this->addActivityLog($request, $mappedStepId, 'mark uncompleted');       
                     }
            }
            return response()->json([
                'status' => 'success',
                'message' => 'Step marked as uncompleted successfully.',
            ], 200);

        } catch(Exception $e){
            \Log::error('Error adding feedback: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating step.'
            ], 500);
        }
    }

    /**
     * @param Request $request
     * @param int $stepId
     * This method will be used to delete feedback
     */

    public function deleteFeedback(Request $request, $stepId)
    {
        try{

            $isStepExist = $this->checkExistStep($stepId);
            if($isStepExist == false){
                return response()->json([
                    'status' => 'success',
                    'message' => '  Step not found.'
                ], 404);
            }

            $mappedStep = $this->updateStep($request, $stepId);
            if($request->has('id')){
                $feedback = StudentDashboardJourneyComment::find($request->id);
                if(!$feedback){
                    throw new Exception('Feedback not found');
                }else{
                    $feedback->delete();
                }
            }
            $this->addActivityLog($request, $mappedStep->id, 'delete feedback');
            return response()->json([
                'status' => 'success',
                'message' => 'Feedback deleted successfully.',
            ], 200);

        } catch(Exception $e){
            \Log::error('Error adding feedback: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while updating step.'
            ], 500);
        }
    }


    /**
     * @param Request $request
     * @param int $mappedStep
     * This method will add activity log
     */
    public function addActivityLog($request, $mappedStepId, $activityType)
    {
        try{
            $logName = "user added $activityType on step";
            // $description = $request->$activityType;
            $description = $activityType;

            // return $description;
        
            if ($activityType == 'mark completed') {
                $description = 'completed';
            }
            if ($activityType == 'mark uncompleted') {
                $description = $request->reason;
            }
            if ($activityType == 'add feedback' || $activityType == 'update feedback') {
                $description = $request->feedback;
            }

            if ($activityType == 'rating') {
                $description = $request->rating;
            }
       
             Activity::create([
                'log_name' => $logName,
                'description' => $description,
                'subject_type' => StudentDashboardJourneyStepsMapping::class,
                'event' => ucfirst($activityType),
                'subject_id' => $mappedStepId,
                'causer_id' => auth('student')->user()->id,
            ]);
        }catch(Exception $e){
            \Log::error('Error adding activity log: ' . $e->getMessage());
            throw $e;
        }
    }
    
    public function getSubmittedSteps($studentJourneySteps, $subjectId, $studentId, $type)
    {   
        $decodeData = json_decode($studentJourneySteps);
        // $totol = $this->calculateTotalParentSteps($decodeData);

        $totalSteps = $this->calcualteTotalSubSteps($decodeData);

        $total = $totalSteps['totalSubSteps'];
        $hideSteps = $totalSteps['hideSteps'];

        $subStepsArray = $this->filterSubSteps($decodeData);
        
        $subjectType = $this->getSubjectType($type);

        $completedStepsExistInMapping = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
        ->where('subject_id', $subjectId)
        ->where('subject_type', $subjectType)
        ->where('status', 1)
        ->whereNotIn('step_id', $hideSteps)
        ->get();

        $step = $completedStepsExistInMapping->count();

        $current = 0;
        $percentage = 0;
        // return $stepExistInMapping;
        if(!$completedStepsExistInMapping->isEmpty()){
            if ($total > 0) {
                $percentage = ($step / $total) * 100;
            } else {
                $percentage = 0;
            }
        }
        if($percentage > 100){
            $percentage = 100;
        }

        $percentage = round($percentage, 0);

        return [
            // 'completed' => $current,
            'percentage' => $percentage,
        ];
    }

    public function getOpportunities(Request $request)
    {
        $user = auth()->user();
        $lmsId = $user->lms_id;

        if ($lmsId === null) {
            return response()->json([
                'message' => 'Student does not have LMS ID',
                'code' => 200
            ]);
        }

        try {
            
        // Prepare filter parameters internally
            $params = $this->prepareFilter();
            $page = $request->has('page') ? $request['page'] : 1;
            $perPage = $request->has('perPage') ? $request['perPage'] : 4;

           

            $response = Http::withOptions([
                'verify' => false,
                'allow_redirects' => true
            ])->withHeaders([
                'apikey' => config('app.edmingle_api_key') ?? '3852d91791d0dddbd1f963b8581c9d19',
                'ORGID' => config('app.edmingle_api_orgid') ?? 792,
            ])->get(config('app.edmingle_api_endpoint') . "admin/student/announcement/{$lmsId}?" . 'cf_filter=' . $params . '&page=' . $page . '&per_page=' . $perPage);


            if ($response->successful()) {
                $data = $response->json();
                foreach ($data['announcements'] as &$announcement) {
                    // Format created_at
                    $announcement['created_at'] = Carbon::createFromTimestamp($announcement['created_at'])
                        ->toIso8601String();
                    // Format updated_at
                    $announcement['updated_at'] = Carbon::createFromTimestamp($announcement['updated_at'])
                        ->toIso8601String();
                }
                return $data;
            } else {  
                //  Handle the case where the request was not successful
                $errorCode = $response->status();
                $errorMessage = $response->body();
                return $errorMessage;
            }
        } catch (\Exception $e) {
        \Log::error($e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function prepareFilter()
    {
        // Prepare filter parameters 
       
        $cfFilter = [
                ["placements_5" => 
                        [
                            "Daily Opportunities","Job Opportunities","Legal Freelancing","General Freelancing","Legal Jobs","Other Jobs","International Job","HR-Jobs","IPR-Jobs","CA/CS Opportunities","Data Privacy-Jobs","Internships","Internship-Legal","IPR Internships","Other Internships","Internships-International","Contest message","Upwork Opportunity","Referral","Upwork Session","Session"
                        ]
                ]        
            ];
        
        $cfFilter = json_encode($cfFilter);
        return $cfFilter;

    }

    /**
     * @param stepId
     * return boolean
     * this method is check weather step is exist or not in database
     */
    public function checkExistStep($stepId): bool
    {
        $step = StudentDashboardJourneyStep::where('id', $stepId)->first();
        if(!$step){
            return false;
        }
        return true;
    }


}
