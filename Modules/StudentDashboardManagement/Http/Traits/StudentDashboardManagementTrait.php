<?php

namespace Modules\StudentDashboardManagement\Http\Traits;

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
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentMyCourses\Http\Resources\AssignmentsDetailsResource;
use Illuminate\Http\Request;


trait StudentDashboardManagementTrait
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

    /**
     * @param $request
     * get all the stpes 
     * @return JsonResponse
     */
    public function getJourneySteps(Request $request)
    { 
        $filters =  $request->all();
        $steps = [];
        try{
           $steps = StudentDashboardJourneyStep::
           filterForType($filters)
           ->get();
           if($steps->isEmpty()){
               return apiResponse(
                [], 
                'No steps found',
                200);
           }else{
            // convert the steps into array of objects with same parent_id and return
            $steps =  $this->transformSteps($steps);
            return apiResponse(
                $steps, 
                'Steps fetched successfully',
                200
            );
           }
             
        } catch(Exception $e){
          \Log::info($e->getMessage());
          return apiResponse(
          [], 
          'Something went wrong', 
          500);
        }
        
    }
    /**
     * @param $steps
     * This method will transform steps into the required format
     * @return array
     */
    public function transformSteps($steps)
    {
        $transformedSteps = [];

        // Group steps by parent_id
        $groupedSteps = collect($steps)->groupBy('parent_id');

        foreach ($groupedSteps as $parent_id => $group) {
            $parentSteps = [];
            foreach ($group as $step) {
                // Add each step to the parentSteps array
                $parentSteps[] = [
                    'title' => $step['title'],
                    'status' => $step['status'] == 1 ? 'Show' : 'Hide',
                    'parent_id' => $step['parent_id'], // Assuming id is the step_id
                    'sequence_id' => $step['sequence_id'],
                    'image' => $step['image'],
                    'type' => $this->stepType($step['type']),
                    // 'category_id' => $step['category_id']
                ];
            }
            // Add parentSteps array to transformedSteps
            $transformedSteps[] = $parentSteps;
        }

        return $transformedSteps;
    }
   
    public function stepType($type)
    {
        if ($type == 1) {
            return 'All';
        } elseif ($type == 2) {
            return 'Course';
        } elseif ($type == 3) {
            return 'Bootcamp';
        } elseif ($type == 4) {
            return 'Package';
        }
    }


    
    /**
     * @param array $request
     * @return Mixed
     * This method is used to save the steps
     */
    // public function createJourneySteps(array $steps)
    // {
    //     $data = json_decode($steps);
    //     foreach ($steps as $key => $step){
    //         //$step = json_parse($step, true);
    //         return $step;
    //         // if(isset($step['id']) && $step['id']){
    //         // $stepExist = StudentDashboardJourneyStep::find($step['id']);
    //         // $stepExist->update($step);
    //         // }
    //         // $studentDashboardJourneySteps = new StudentDashboardJourneyStep([
    //         //     'title' => $step['title'],
    //         //     'status' => $step['status'],
    //         //     'parent_id' => $step['parent_id'],
    //         //     'sequence_id' => $step['sequence_id'],
    //         //     if ($step->file('icon')) {
    //         //         $file = $request->file('icon');
        
    //         //         // Generate a file name with extension
    //         //         $fileName =
    //         //             'file_' .
    //         //             auth()->user()->id .
    //         //             time() .
    //         //             '.' .
    //         //             $file->getClientOriginalExtension();
        
    //         //         // Save the file
    //         //         $originalFileName = $file->getClientOriginalName();
        
    //         //         $file->storeAs('uploads/step/icon', $fileName, 's3');
        
    //         //         $path = Storage::disk('s3')->url(
    //         //             "uploads/step/icon/{$fileName}"
    //         //         );
    //         //     'image' => $path ?? null,
    //         //     }
                
    //         //     'stepable_id' => $step['stepable_id'] ?? null,
    //         //     'stepable_type' => $step['stepable_type'] ?? null,
    //         //     'type' => $step['type'] ?? null,
    //         //     'is_draft' => $step['is_draft'],
    //         //     'created_by' => $step['created_by'],
    //         //     'updated_by' => $step['updated_by'],
    //         // ]) 
    //     }
    //     // $steps = $request->all();
    //     // $steps = StudentDashboardJourneyStep::create($steps);
    //     return $steps;

    // }
}
