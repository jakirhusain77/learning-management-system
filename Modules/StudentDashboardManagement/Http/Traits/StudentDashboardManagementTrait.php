<?php

namespace Modules\StudentDashboardManagement\Http\Traits;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Bootcamp\Http\Resources\SearchBootcampResource;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\Package\Entities\Package;
use Modules\StudentDashboard\Http\Traits\StudentDashboardTrait;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyComment;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\StudentDashboardManagement\Jobs\StudentDashboardManagementCsvDownloadStart;
use Modules\StudentDashboardManagement\Jobs\UpdateStepsForOldStudents;
use Modules\StudentDashboardManagement\Repositories\Interfaces\StudentDashboardManagementRepositoryInterface;

trait StudentDashboardManagementTrait
{
//   use StudentDashboardTrait;
    /**
     * @param $request
     * get all the stpes 
     * @return JsonResponse
     */
    public function getJourneySteps(Request $request)
    {
        $filters = $request->all();
        $steps = [];
    
        try {
            $steps = StudentDashboardJourneyStep::filterForType($filters)
                ->orderBy('sequence_id')
                ->orderBy('id')
                ->get();
           
                
            if ($steps->isEmpty()) {
                $isDrafted = $this->isDraftedCheck($filters);
                $isDrafted = $isDrafted > 0 ? 'Yes' : 'No';
                $data = [
                    'isDraftData' => $isDrafted,
                ];
                
                return apiResponse(
                    $data,
                    'No steps found',
                    200
                );

            } else {
                // Find the root steps (those with parent_id null)
                $rootSteps = $steps->where('parent_id', null);
                
                $formatedSteps = [];
                // Loop through root steps and format each
                foreach ($rootSteps as $rootStep) {
                    $formatedSteps[] = $this->formatStep($rootStep, $steps);
                }
                
                $isDrafted = $this->isDraftedCheck($filters);
                $isDrafted = $isDrafted > 0 ? 'Yes' : 'No';
                
                $data = [
                    'type' => $this->stepType($filters['type']),
                    'is_draft' => (int)$filters['is_draft'],
                    'steps' => $formatedSteps,
                    'isDraftData' => $isDrafted,
                ];
    
                return apiResponse(
                    $data,
                    'Steps fetched successfully',
                    200
                );
            }
        } catch (Exception $e) {
            \Log::error($e->getMessage());
            return apiResponse(
                [],
                'Something went wrong',
                500
            );
        }
    }
    

    /**
     * @param $steps
     * This method will transform steps into the required format
     * @return array
     */
    protected function formatStep($step, $steps)
    {
      
        try{
            
        $formattedStep = [
            'id' => $step->id,
            'title' => $step->title,
            'description' => $step->description,
            'subSteps' => null,
            'isVisible' => $step->status,
            'sequenceId' => $step->sequence_id,
            'image' => $step->image,
            'old_id' => $step->old_id ?? null,
            'idDeletable' => ($step->is_published == 0 && $step->old_id == null) ? 'Yes' : 'No',
            'reference_id' => $step->reference_id ?? 0,
            'is_editable' => isset($step->is_editable) ? $step->is_editable : 'Yes',
            'is_for_old' => isset($step->is_for_old) ? $step->is_for_old : '0',
            'is_for_new' => isset($step->is_for_new) ? $step->is_for_new : '0',
            'is_hide_for_old' => isset($step->is_hide_for_old) ? $step->is_hide_for_old : '1',
            'is_hide_for_new' => isset($step->is_hide_for_new) ? $step->is_hide_for_new : '1',
        ];
       
       
        
        // Check if the current step is a root step (parent_id is null)
        if ($step->parent_id === null) {
            $formattedStep['stepId'] = $step->sequence_id;
        }

        foreach ($steps as $subStep) {
            $subStep = (object)$subStep;
            if ($subStep->parent_id === $step->id) {
                $formattedStep['subSteps'][] = $this->formatStep($subStep, $steps);
            }
        }
        
        return $formattedStep;
       } catch (Exception $e){
        \Log::error($e->getMessage());
        throw $e;
       }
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
    public function createJourneySteps(array $data)
    {   
        // return $data;
        // Check for courseId and set type and subjectId accordingly
        if(isset($data['courseId']) && $data['courseId'] !== '') {
            $data['type'] = 2;
            $data['subjectId'] = $data['courseId'];
            unset($data['courseId']);
        }
        // Check for coureCategoryId and set type and subjectId accordingly
        elseif(isset($data['courseCategoryId']) && !isset($data['courseId'])) {
            $data['type'] = 5;
            $data['subjectId'] = $data['courseCategoryId'];
        }
        // Check for bootcampId and set subjectId accordingly
        elseif(isset($data['bootcampId']) && $data['bootcampId'] !== '') {
            $data['subjectId'] = $data['bootcampId'];
        }
        // Check for packageId and set subjectId accordingly
        elseif(isset($data['packageId']) && $data['packageId'] !== '') {
            $data['subjectId'] = $data['packageId'];
        }

        // if new steps are added then update dashboard jaourney for old students
        if($data['is_draft'] == 0)
        {
            $query = StudentDashboardJourneyStep::where('type' , $data['type']);
            
            if(isset($data['subjectId'])){
                $query->where('stepable_id' , $data['subjectId']);
            }

            $stepsExist = $query->first();

            if(!empty($stepsExist)){
                UpdateStepsForOldStudents::dispatch($data)->onQueue('default_high');
            }
        }
    
        // return  $data;
        
        if($data['is_draft'] == 1){
            return $this->saveDraftSteps($data);
        } else{
            $createdSubSteps = [];
            try{
                $draftStepIds = [];
                foreach ($data['steps'] as $step){
                    
                    if(isset($step['id']) && $step['id'] != '' && ($step['is_editable'] == "Yes" || $step['reference_id'] != "0")){
                        $stepDatass = StudentDashboardJourneyStep::find($step['id']);
                        if(isset($step['old_id']) && $step['old_id'] != '' &&  $stepDatass['is_parent_step'] != 1){
                            $stepExist = StudentDashboardJourneyStep::find($step['old_id']); 
                            $draftStep = StudentDashboardJourneyStep::find($step['id']);
                            $draftStep->delete();    
                        }else{
                        $stepExist = StudentDashboardJourneyStep::find($step['id']);  
                        }
                        if($stepExist){
                            $stepExist->update([
                                'title' => $step['title'] ?? null,
                                'description' => $step['description'] ?? null,
                                'status' => $step['isVisible'] ?? null,
                                'parent_id' =>   null,
                                'sequence_id' => $step['stepId'] ?? null,
                                'image' => $step['image'] ?? null,
                                // 'stepable_type' => $data['type'] ?? null,
                                'stepable_id' => $stepExist['stepable_id'] ?? null,
                                'type' => $data['type'] ?? null,
                                'is_published' => StudentDashboardJourneyStep::IS_PUBLISHED,
                                'old_id' =>  null,
                                'reference_id' =>  $stepExist['is_parent_step'] == 1 ? $stepExist['old_id']  : $stepExist['reference_id'],
                                'created_by' => auth()->user()->id ?? 1,
                                'updated_by' => auth()->user()->id ?? 1,
                                'is_parent_step' => $stepExist['is_parent_step'] ?? 0,
                                'is_for_old' => $step['is_for_old'] ?? 0,
                                'is_for_new' => $step['is_for_new'] ?? 0,
                                'is_hide_for_old' => $step['isVisible'] == 0 ? 0 : $step['is_hide_for_old'],
                                'is_hide_for_new' => $step['isVisible'] == 0 ? 0 : $step['is_hide_for_new'],
                            ]);
                            // $stepExist->update($step);
                            $stepExist->refresh();
                            $parentStep = $stepExist;
                        }
        
                    }else{ 
                        
                    $parentStep = StudentDashboardJourneyStep::create([
                        'title' => $step['title'] ?? null,
                        'description' => $step['description'] ?? null,
                        'status' => $step['isVisible'] ?? null,
                        'parent_id' =>   null,
                        'sequence_id' => $step['stepId'] ?? null,
                        'image' => $step['image'] ?? null,
                        // 'stepable_type' => $data['type'] ?? null,
                        'stepable_id' => $data['subjectId'] ?? null,
                        'type' => $data['type'] ?? null,
                        'is_published' => StudentDashboardJourneyStep::IS_PUBLISHED,
                        'old_id' =>  null,
                        'reference_id' => $step['id'] ?? null,
                        'created_by' => auth()->user()->id ?? 1,
                        'updated_by' => auth()->user()->id ?? 1,
                        'is_parent_step' => 0,
                        'is_for_old' => $step['is_for_old'] ?? 0,
                        'is_for_new' => $step['is_for_new'] ?? 0,
                        'is_hide_for_old' => $step['isVisible'] == 0 ? 0 : $step['is_hide_for_old'],
                        'is_hide_for_new' => $step['isVisible'] == 0 ? 0 : $step['is_hide_for_new'],
                    ]);
                    }
                    foreach($step['subSteps'] as $substeps){
                        
                        if(isset($substeps['id']) && $substeps['id'] != '' && ($substeps['is_editable'] == "Yes" || $substeps['reference_id'] != "0")){
                            $subStepDatas = StudentDashboardJourneyStep::find($substeps['id']);


                            if(isset($substeps['old_id']) && $substeps['old_id'] != '' && $subStepDatas['is_parent_step'] != 1){
                                $substepExist = StudentDashboardJourneyStep::find($substeps['old_id']);
                                $draftSubStep = StudentDashboardJourneyStep::find($substeps['id']);
                                $draftSubStep->delete();
                            }else{
                            $substepExist = StudentDashboardJourneyStep::find($substeps['id']);
                            }

                            if($substepExist){
                                $substepExist->update([
                                    'title' => $substeps['title'] ?? null,
                                    'status' => $step['isVisible'] == 0 ? 0 : $substeps['isVisible'],
                                    'parent_id' => $parentStep->id ?? null,
                                    'sequence_id' => $substeps['sequenceId'] ?? null,
                                    // 'image' => $substeps['image'] ?? null,
                                    'stepable_type' => $substeps['type'] ?? null,
                                    'stepable_id' => $substepExist['stepable_id'] ?? null,
                                    'type' => $data['type'] ?? null,
                                    'is_published' => StudentDashboardJourneyStep::IS_PUBLISHED,
                                    'old_id' =>  null,
                                    'reference_id' => $substepExist['is_parent_step'] == 1 ? $substepExist['old_id'] :  $substepExist['reference_id'],
                                    'created_by' => auth()->user()->id ?? 1,
                                    'updated_by' => auth()->user()->id ?? 1,
                                    'is_parent_step' => $substepExist['is_parent_step'] ?? 0,
                                    'is_for_old' => $step['is_for_old'] ?? 0,
                                    'is_for_new' => $step['is_for_new'] ?? 0,
                                    'is_hide_for_old' => $substeps['isVisible'] == 1 ? ($step['isVisible'] == 0 ? 0 : $step['is_hide_for_old']) : $substeps['isVisible'],
                                    'is_hide_for_new' => $substeps['isVisible'] == 1 ? ($step['isVisible'] == 0 ? 0 : $step['is_hide_for_new']) : $substeps['isVisible'], //$step['isVisible'] == 0 ? 0 : $step['is_hide_for_new'],
                                ]);
                                // $substepExist->refresh();
                            }
                        }else{
                            $substepData = [
                                'title' => $substeps['title'] ?? null,
                                'status' => $step['isVisible'] == 0 ? 0 : $substeps['isVisible'],
                                'parent_id' => $parentStep->id ?? null,
                                'sequence_id' => $substeps['sequenceId'] ?? null,
                                'stepable_type' => $substeps['type'] ?? null,
                                'stepable_id' => $data['subjectId'] ?? null,
                                'type' => $data['type'] ?? null,
                                'is_published' => StudentDashboardJourneyStep::IS_PUBLISHED,
                                'old_id' => null,
                                'reference_id' => $substeps['id'] ?? null,
                                'created_by' => auth()->user()->id ?? 1,
                                'updated_by' => auth()->user()->id ?? 1,
                                'is_parent_step' => 0,
                                'is_for_old' => $step['is_for_old'] ?? 0,
                                'is_for_new' => $step['is_for_new'] ?? 0,
                                'is_hide_for_old' => $step['isVisible'] == 0 ? 0 : $step['is_hide_for_old'],
                                'is_hide_for_new' => $step['isVisible'] == 0 ? 0 : $step['is_hide_for_new'],
                            ];

                                if (isset($substeps['imageFile'])) {
                                    $file = $substeps['imageFile'];
                                    // dd($file);
                                        // Generate a file name with extension
                                        $fileName = 'file_' . auth()->user()->id .
                                        '_' . time() . '.' . 
                                        $file->getClientOriginalExtension();
                            
                                        // Save the file
                                        $originalFileName = $file->getClientOriginalName();
                            
                                        $file->storeAs('uploads/result/feedback', $fileName, 's3');
                            
                                        $path = Storage::disk('s3')->url(
                                            "uploads/result/feedback/{$fileName}"
                                        );
                                        $substepData['image'] = $path;
                                }
                           
                            $createdSubStep = StudentDashboardJourneyStep::create($substepData);

                            // $createdSubSteps[] = $createdSubStep; 
                        }

                    }

                }
                return apiResponse($createdSubSteps, 'Steps created successfully', 200);
            }catch(Exception $e){
                \Log::info($e->getMessage());
                return apiResponse([], $e->getMessage(), 500);

            }
        }
    }

    /**
     * @param array $request
     * $return Mixed
     * This method is used to save steps as draft
     */

    public function saveDraftSteps(array $data)
    {
        $createdSubSteps = [];
        try{
           foreach ($data['steps'] as $step){
               if(isset($step['id']) && $step['id'] != ''){
                   $stepExist = StudentDashboardJourneyStep::find($step['id']);
                   if($stepExist){
                    if($stepExist->is_published == StudentDashboardJourneyStep::IS_PUBLISHED){
                        $isParent = 0;
                        if(isset($step['reference_id']) && $step['is_editable'] == "No"){
                            $isParent = 1;
                        }
                        $parentStep = StudentDashboardJourneyStep::create([
                            'title' => $step['title'] ?? null,
                            'description' => $step['description'] ?? null,
                            'status' => 1,
                            'parent_id' =>   null,
                            'sequence_id' => $step['stepId'] ?? null,
                            'image' => $step['image'] ?? null,
                            'stepable_type' => $data['type'] ?? null,
                            'stepable_id' => $data['subjectId'] ?? null,
                            'type' => $data['type'] ?? null,
                            'is_published' => StudentDashboardJourneyStep::NOT_PUBLISHED,
                            'old_id' => $step['id'] ?? null,
                            'created_by' => auth()->user()->id ?? 1,
                            'updated_by' => auth()->user()->id ?? 1,
                            'is_parent_step' => $isParent,
                        ]); 
                    }else{
                       $stepExist->update([
                           'title' => $step['title'] ?? null,
                           'description' => $step['description'] ?? null,
                           'status' => 1,
                           'parent_id' =>   null,
                           'sequence_id' => $step['stepId'] ?? null,
                           'image' => $step['image'] ?? null,
                           'stepable_type' => $step['type'] ?? null,
                           'stepable_id' => $stepExist['stepable_id'] ?? null,
                           'is_published' => $stepExist->is_published,
                           'old_id' => isset($step['old_id']) ? $step['old_id'] : null,
                           'created_by' => auth()->user()->id ?? 1,
                           'updated_by' => auth()->user()->id ?? 1,
                           'is_parent_step' => $stepExist->is_parent_step
                       ]);
                       // $stepExist->update($step);
                       $stepExist->refresh();
                       $parentStep = $stepExist;
                    }
                   }
   
               }else{
               $parentStep = StudentDashboardJourneyStep::create([
                   'title' => $step['title'] ?? null,
                   'description' => $step['description'] ?? null,
                   'status' => 1,
                   'parent_id' =>   null,
                   'sequence_id' => $step['stepId'] ?? null,
                   'image' => $step['image'] ?? null,
                   'stepable_type' => $data['type'] ?? null,
                   'stepable_id' => $data['subjectId'] ?? null,
                   'type' => $data['type'] ?? null,
                   'is_published' => StudentDashboardJourneyStep::NOT_PUBLISHED,
                   'old_id' => null,
                   'created_by' => auth()->user()->id ?? 1,
                   'updated_by' => auth()->user()->id ?? 1,
                   'is_parent_step' => 0
               ]);
               }
               foreach($step['subSteps'] as $substeps){
                   if(isset($substeps['id']) && $substeps['id'] != ''){
                       $substepExist = StudentDashboardJourneyStep::find($substeps['id']);
                       if($substepExist){
                        if($substepExist->is_published == StudentDashboardJourneyStep::IS_PUBLISHED){
                            $isParent = 0;
                            if(isset($substeps['reference_id']) && $substeps['is_editable'] == "No"){
                                $isParent = 1;
                            }
                            $substepData = [
                                'title' => $substeps['title'] ?? null,
                                'status' => $substeps['isVisible'] ?? null,
                                'parent_id' => $parentStep->id ?? null,
                                'sequence_id' => $substeps['sequenceId'] ?? null,
                                // 'image' => $substeps['image'] ?? null,
                                'stepable_type' => $substeps['type'] ?? null,
                                'stepable_id' => $data['subjectId'] ?? null,
                                'type' => $data['type'] ?? null,
                                'is_published' => StudentDashboardJourneyStep::NOT_PUBLISHED,
                                'old_id' =>  $substeps['id'] ?? null,
                                'created_by' => auth()->user()->id ?? 1,
                                'updated_by' => auth()->user()->id ?? 1,
                                'is_parent_step' => $isParent
                            ];
     
                                // if (isset($substeps['imageFile'])) {
                                //     $file = $substeps['imageFile'];
                                //     // dd($file);
                                //         // Generate a file name with extension
                                //     $fileName =
                                //             'file_' .
                                //             auth()->user()->id .
                                //             time() .
                                //             '.' .
                                //             $file->getClientOriginalExtension();
                            
                                //         // Save the file
                                //         $originalFileName = $file->getClientOriginalName();
                            
                                //         $file->storeAs('uploads/result/feedback', $fileName, 's3');
                            
                                //         $path = Storage::disk('s3')->url(
                                //             "uploads/result/feedback/{$fileName}"
                                //         );
                                //         $substepData['image'] = $path;
                                // }
                                
     
                            $createdSubStep = StudentDashboardJourneyStep::create($substepData);
                        }else{
                           $substepExist->update([
                               'title' => $substeps['title'] ?? null,
                               'status' => $substeps['isVisible'] ?? null,
                               'parent_id' => $parentStep->id ?? null,
                               'sequence_id' => $substeps['sequenceId'] ?? null,
                               // 'image' => $substeps['image'] ?? null,
                               'stepable_type' => $substeps['type'] ?? null,
                               'stepable_id' => $substepExist['stepable_id'] ?? null,
                               'type' => $data['type'] ?? null,
                               'is_published' => $substepExist->is_published,
                               'old_id' => isset($substeps['old_id']) ? $substeps['old_id'] : null,
                               'created_by' => auth()->user()->id ?? 1,
                               'updated_by' => auth()->user()->id ?? 1,
                               'is_parent_step' => $substepExist->is_parent_step
                           ]);
                        //    if(isset($substeps['imageFile'])){
                        //        $file = $substeps['imageFile'];
                        //        $fileName = 'file_' . auth()->user()->id .
                        //               '_' . time() . '.' . 
                        //               $file->getClientOriginalExtension();

                        //        $originalFileName = $file->getClientOriginalName();
                       
                        //            $file->storeAs('uploads/result/feedback', $fileName, 's3');
                       
                        //            $path = Storage::disk('s3')->url(
                        //                "uploads/result/feedback/{$fileName}"
                        //            );
                        //            $substeps['image'] = $path;
                        //        $substepExist->update([
                        //          'image' => $substeps['image']
                        //        ]);
                        //    }        
                           //  $substepExist->refresh();
                        }
                       }
                       
                   }else{
                       $substepData = [
                           'title' => $substeps['title'] ?? null,
                           'status' => $substeps['isVisible'] ?? null,
                           'parent_id' => $parentStep->id ?? null,
                           'sequence_id' => $substeps['sequenceId'] ?? null,
                           'stepable_type' => $substeps['type'] ?? null,
                           'stepable_id' => $data['subjectId'] ?? null,
                           'type' => $data['type'] ?? null,
                           'is_published' => StudentDashboardJourneyStep::NOT_PUBLISHED,
                           'old_id' =>  null,
                           'created_by' => auth()->user()->id ?? 1,
                           'updated_by' => auth()->user()->id ?? 1,
                           'is_parent_step' => 0
                       ];

                        //    if (isset($substeps['imageFile'])) {
                        //        $file = $substeps['imageFile'];
                        //        // dd($file);
                        //            // Generate a file name with extension
                        //        $fileName =
                        //                'file_' .
                        //                auth()->user()->id .
                        //                time() .
                        //                '.' .
                        //                $file->getClientOriginalExtension();
                       
                        //            // Save the file
                        //            $originalFileName = $file->getClientOriginalName();
                       
                        //            $file->storeAs('uploads/result/feedback', $fileName, 's3');
                       
                        //            $path = Storage::disk('s3')->url(
                        //                "uploads/result/feedback/{$fileName}"
                        //            );
                        //            $substepData['image'] = $path;
                        //    }
                           

                       $createdSubStep = StudentDashboardJourneyStep::create($substepData);

                       $createdSubSteps[] = $createdSubStep; 
                   }

               }

           }
           return apiResponse($createdSubSteps, 'Steps created successfully', 200);
       }catch(Exception $e){
           \Log::info($e->getMessage());
           return apiResponse([], $e->getMessage(), 500);

       }

    }

    /** @param $studentId $subjectId
     * @return Collection
     * This method will return all the steps of student for perticalur subject
     */
    public function getMappedSteps($studentId , $subjectId, $status)
    {
        return  StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
        ->where('subject_id', $subjectId)
        ->where('status', $status)
         ->count();

    }

      /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->studentDashboardManagementRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->studentDashboardManagementRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->studentDashboardManagementRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }
    
    /**
     * @param Request $request
     * @return JsonResponse
     * This method is used to export data in csv
     */
    public function export(Request $request) : JsonResponse
    {
        StudentDashboardManagementCsvDownloadStart::dispatch(
            auth()->user(),
            $request->all()
        );

        return apiResponse('', 'Student Dashboard Management Csv file exporting started');
        // return $this->studentDashboardManagementRepo->export($request);
    }

    /**
     * @param Request $request
     * 
     */
    public function getJourneyDetails(Request $request)
    { 
        $validated = $request->validate([
            'studentId' => 'required',
            'subjectType' => 'required|in:course,bootcamp,package',
            'subjectId' => 'required',
        ]);
        $typeId = $validated['subjectType'] . '_id';

        $subjectType = $this->getSubjectType($validated['subjectType']);

        if($request->enrollmentId){
            $studentJourneySteps = Enrollment::where('id' , $request->enrollmentId)
            ->pluck('dashboard_journey_steps')
            ->first();
        } else{
        
        $studentJourneySteps = Enrollment::where('student_id' , $validated['studentId'])
            ->where('status', '!=', Enrollment::PENDING)
            ->where($typeId, $validated['subjectId'])
            ->latest('id') // Use latest() method
            ->pluck('dashboard_journey_steps')
            ->first();
        }
        // return $studentJourneySteps;

        // Decode the JSON string to a PHP array
         $decodedData = json_decode($studentJourneySteps);
        //  return $decodedData;
         if(!$decodedData){
            return response()->json([
                'status' => 'success',
                'data' => []
            ]);
        }

        

        // $total = $this->calcualteTotalSubSteps($decodedData);

        $totalSteps = $this->calcualteTotalSubSteps($decodedData);

        $total = $totalSteps['totalSubSteps'];
        $hideSteps = $totalSteps['hideSteps'];

        $stepExistInMapping = StudentDashboardJourneyStepsMapping::where('student_id', $validated['studentId'])
        ->where('subject_id', $validated['subjectId'])
        ->where('subject_type', $subjectType)
        ->where('status', 1)
        ->whereNotIn('step_id', $hideSteps)
        ->with(['comments' => function ($query) {
            // $query->select('id', 'feedback', 'created_at', 'type', 'step_id')
                $query->where('type', StudentDashboardJourneyComment::FEEDBACK)
                ->orderBy('created_at', 'desc')
                ->get();
        }])
        ->get();

        $step = $stepExistInMapping->count();


        $current = 0;
        $percentage = 0;
        // return $stepExistInMapping;
        if(!$stepExistInMapping->isEmpty()){
            if ($total > 0) {
                $percentage = ($step / $total) * 100;
            } else {
                $percentage = 0;
            }
        }
       
        if($stepExistInMapping->isEmpty()){
            $stepExistInMapping = StudentDashboardJourneyStepsMapping::where('student_id', $validated['studentId'])
                    ->where('subject_id', $validated['subjectId'])
                    ->where('subject_type', $subjectType)
                    ->whereNotIn('step_id', $hideSteps)
                    ->with(['comments' => function ($query) {
                        // $query->select('id', 'feedback', 'created_at', 'type', 'step_id')
                            $query->where('type', StudentDashboardJourneyComment::FEEDBACK)
                            ->orderBy('created_at', 'desc')
                            ->get();
                    }])
                    ->get();
        }

        $subStepsArray = $this->filterSubSteps($decodedData);

        $currentParentAndSubStep = $this->getCurrentSubStepName($studentJourneySteps, $validated['studentId'], $validated['subjectId'], $subjectType);
        // $current = $this->getCurrentParentStep($studentJourneySteps, $lastStepId, $lastStepStatus);
        // $subStepName = $this->getSubStepName($studentJourneySteps, $lastStepId , $lastStepStatus);
       
        $totalParentSteps = $this->calculateTotalParentSteps($decodedData);
        
        // $completed = null;
        // $percentage = null;
        // if(gettype($current) == 'string'){
        //     $completed = $current;
        //     $percentage = 100;
        // }else{
        // $completed = $current - 1;
        // $percentage = $completed > 0 ? $completed * 100 / $totalParentSteps : 0;
        // }

        if($stepExistInMapping->isEmpty()){     
        $formatData = $this->formatSteps($decodedData, null);
        }else{
            $mappedStepIds = $stepExistInMapping->pluck('step_id')->toArray();
            // return  $mappedStepIds;
            foreach ($decodedData as $step) {
                if (in_array($step->id, $mappedStepIds)) {
                    $matchingStep = $stepExistInMapping->where('step_id', $step->id)->first();
                    $step->markStatus = $matchingStep->status;
                    $step->comments = $matchingStep->comments;
                    $step->stepMappingId = $matchingStep->id;
                    $step->rating = $matchingStep->rating;
                }
            }
            // return $decodedData;
            $formatData = $this->formatSteps($decodedData, null); 
        }  
        $student = Student::where('id', $validated['studentId'])->select('id', 'full_name')->first();


        return response()->json([
            'status' => 'success',
            'data' => $formatData,
            'student' => $student,
            'totalSteps' => $totalParentSteps,
            'current' => $currentParentAndSubStep['parentStepSequenceId'],
            'subStepName' => $currentParentAndSubStep['subStepTitle'],
            // 'completed' => $completed,
            'percentage' => $percentage
        ]);
    }

    protected function formatSteps($steps, $parentId)
    {
        $formattedSteps = [];

        foreach ($steps as $step) {
            if ($step->parent_id === $parentId) {
                $formattedStep = [
                    'id' => $step->id,
                    'title' => $step->title,
                    'description' => isset($step->description) ? $step->description : null,
                ];

                // Format subSteps if they exist
                $subSteps = $this->formatSteps($steps, $step->id);
                if (!empty($subSteps)) {
                    $subStepsStatus = collect($subSteps)->pluck('status');
                    $mainStepStatus = $subStepsStatus->contains(0) ? 0 : 1;
                    $formattedStep['status'] = $mainStepStatus;
                    $formattedStep['subSteps'] = $subSteps;
                    $formatedSteps['is_deleted'] = ($step?->is_hide_for_old ?? 1) == 0 ? 1 : 0;
                }

                // Include status if parent_id is not null
                if ($step->parent_id != null) {
                    $formattedStep['imageUrl'] = $step->image;
                    $formattedStep['status'] = property_exists($step, 'markStatus') ? $step->markStatus : 0;
                    $formattedStep['stepMappingId'] = property_exists($step, 'stepMappingId') ? $step->stepMappingId : 0;
                    $formattedStep['rating'] = property_exists($step, 'rating') ? $step->rating : null;

                    if (isset($step->comments) && $step->comments->isNotEmpty()) {
                        // $formattedStep['comments'] = $step->comments->map(function ($comment) {
                        $latestComment = $step->comments->first();
                            $formattedStep['comment'] = [
                                'id' => $latestComment->id,
                                'feedback' => $latestComment->feedback,
                                'created_at' => $latestComment->created_at,
                                'updated_at' => $latestComment->created_at != $latestComment->updated_at ? $latestComment->updated_at : null
                            ];
                        // })->toArray();
                    } else {
                        $formattedStep['comment'] = null;
                    }

                }

                $formattedSteps[] = $formattedStep;
            }
        }

        return $formattedSteps;
    }


    public function getSubjectType($type)
    {
        switch ($type) {
            case 'course':
                return Course::class;
            case 'bootcamp':
                return Bootcamp::class;
            case 'package':
                return Package::class;
            default:
                return '';
        }
    }


        /**
     * @param int $stepMappingId
     * @return mixed
     */
    public function stepActivityLog($id)
    {
        $mappedStep = StudentDashboardJourneyStepsMapping::find($id);
        if (!$mappedStep) {
            return apiResponse([], 'No action taken on this step by student',  200);
        }
        return $this->logOfJourneyStep(
            $id,['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }

    public function isDraftedCheck($filters)
    {
        $filters['is_draft'] = 1;
        return StudentDashboardJourneyStep::filterForType($filters)->count();
    }

    protected function calculateTotalParentSteps($steps) {
        $totalStep = 0;
        $hideSteps =[];
        foreach ($steps as $step) {
            if ($step->parent_id === null) {
                if(isset($step->is_hide_for_old) && $step->is_hide_for_old == 0){
                    $hideSteps[] = $step->id;
                }else{
                $totalStep++;
                }
            }
        
        }
        return $totalStep;
    }

    /**
     * @param $steps
     * This mehtod is used to get total substeps for a student
     */
    protected function calcualteTotalSubSteps($steps)
    {
        $totalSubSteps = 0;
        $hideSteps =[];
        foreach ($steps as $step) {
            if ($step->parent_id != null) {
                if(isset($step->is_hide_for_old) && $step->is_hide_for_old == 0){
                    $hideSteps[] = $step->id;
                }else{
                $totalSubSteps++;
                }
            }
        }
        return ['totalSubSteps' => $totalSubSteps, 'hideSteps' => $hideSteps];
    }

    /**
     * @param $steps
     * This method is used to get substeps as array of objects
     */
    function filterSubSteps($steps)
    {
        $subSteps = array_filter($steps, function ($step) {
            return $step->parent_id !== null;
        });

        // Re-index the array to ensure consecutive integer keys
        $subSteps = array_values($subSteps);

        return $subSteps;
    }



    /**
     * @param int $stepId
     * @return int
     * This method will return parent's step's  sequence id of step that student is currently on
     */

     public function getCurrentParentStep($studentStepps, $maxStepId, $status)
    {
        $dcodeData = json_decode($studentStepps);
    
        // Find the step with $maxStepId
        $step = null;
        $HidedSteps = [];
        foreach ($dcodeData as $journeyStep) {
            if($journeyStep->parent_id == null && isset($journeyStep->is_hide_for_old) && $journeyStep->is_hide_for_old == 0){
                $HidedSteps[] = $journeyStep->id;           
            }
        }
        $decodedData = $dcodeData->filter(function ($step) use ($HidedSteps) {
           return !in_array($step->id, $HidedSteps);
        });

        foreach ($decodedData as $journeyStep) {
            if ($journeyStep->id == $maxStepId) {
                $step = $journeyStep;
                break;
            }
        }
    
        if ($step) {
            // If status is 1, find the parent step's sequence ID of the next parent step
            if ($status == 1) {
                // check if any other substep exist for this parent id
                $nextParentSequenceId = null;
                foreach ($decodedData as $journeyStep) {
                    if ($journeyStep->parent_id === $step->parent_id && $journeyStep->sequence_id > $step->sequence_id) {
                        $nextParent = StudentDashboardJourneyStep::find($journeyStep->parent_id);
                        $nextParentSequenceId = $nextParent->sequence_id;
                        break;
                    }else{
                        if ($journeyStep->parent_id === null && $journeyStep->id > $step->parent_id) {
                            $nextParentSequenceId = $journeyStep->sequence_id;
                            break;
                        }
                    }
                }
                

                // $nextParentSequenceId = null;
                // foreach ($dcodeData as $journeyStep) {
                //     if ($journeyStep->parent_id === null && $journeyStep->sequence_id > $step->sequence_id) {
                //         $nextParentSequenceId = $journeyStep->sequence_id;
                //         break;
                //     }
                // }
                if($nextParentSequenceId == null){
                    $nextParentSequenceId = 'All Completed';
                    // $nextParentSequenceId = $this->calculateTotalParentSteps($dcodeData);      
                }
                return $nextParentSequenceId;
            } elseif ($status == 0) {
                // If status is 0, find the parent step's sequence ID of the current step
                if ($step->parent_id !== null) {
                    foreach ($decodedData as $journeyStep) {
                        if ($journeyStep->id == $step->parent_id) {
                            return $journeyStep->sequence_id;
                        }
                    }
                } else {
                    return $step->sequence_id; // Return the current step's sequence ID if it's a parent step
                }
            }
        }
    
        // return null; // or default value if necessary
    }
    
    /**
     * @param int $stepId
     * @return String
     * This method will return current sub-step name
     */
    public function getSubStepName($studentStepps, $maxStepId, $status)
    {
        $dcodeData = json_decode($studentStepps);
        // Find the step with $maxStepId
        $currentStep = null;
        foreach ($dcodeData as $journeyStep) {
            if ($journeyStep->id == $maxStepId) {
                $currentStep = $journeyStep;
                break;
            }
        }

        if ($currentStep) {
            if ($status == 1) {

                $currentSubstep = null;
                foreach ($dcodeData as $journeyStep) {
                    if ($journeyStep->parent_id === $currentStep->parent_id && $journeyStep->sequence_id > $currentStep->sequence_id) {
                        $currentSubstep = $journeyStep->title;
                        break;
                    }else{
                        if ($journeyStep->parent_id > $currentStep->parent_id) {
                            $currentSubstep = $journeyStep->title;
                            break;
                        }
                    }
                }
                if($currentSubstep == null){
                    $currentSubstep = 'All Completed';
                }
                return $currentSubstep;
            
                
            } elseif ($status == 0) {
                // If status is 0, return the title of the current step
                return $currentStep->title;
            }
        }

        // return null; // or default value if necessary
    }

    /**
     * @param int $subStepId
     * @param array $dcodeData
     * @param string $subjectType
     * @return String
     * This method will return current sub-step name


    /**
     * @param int $stepId
     * @return String
     * This method will return current sub-step id
     */
    public function getSubStepId($studentStepps, $maxStepId, $status)
    {
        $dcodeData = json_decode($studentStepps);
        // Find the step with $maxStepId
        $currentStep = null;
        foreach ($dcodeData as $journeyStep) {
            if ($journeyStep->id == $maxStepId) {
                $currentStep = $journeyStep;
                break;
            }
        }

        if ($currentStep) {
            if ($status == 1) {

                $currentSubstep = null;
                foreach ($dcodeData as $journeyStep) {
                    if ($journeyStep->parent_id === $currentStep->parent_id && $journeyStep->sequence_id > $currentStep->sequence_id) {
                        $currentSubstep = $journeyStep->id;
                        break;
                    }else{
                        if ($journeyStep->parent_id > $currentStep->parent_id) {
                            $currentSubstep = $journeyStep->id;
                            break;
                        }
                    }
                }
                if($currentSubstep == null){
                    $currentSubstep = 'All Completed';
                }
                return $currentSubstep;
            
                
            } elseif ($status == 0) {
                // If status is 0, return the title of the current step
                return $currentStep->id;
            }
        }

        // return null; // or default value if necessary
    }
    
    /**
     * @return jsonResponse
     * @param Request $request
     * This method will return list of courses based on categoryId
     */
    public function getCourses(Request $request)
    {
        try{
            // $offset = $request->offset ?? 0;
            // $limit = $request->limit ?? 50;
            
            $query = Course::query()
                ->select('id', 'course_name')
                ->where('status', Course::STATUS_ACTIVE);
            
            if (!is_null($request->search)) {
                $query->where('course_name', 'LIKE', '%' . $request->search . '%');
            }

            if (!is_null($request->categoryId) && $request->categoryId != 100) {
                $query->where('course_category_id', $request->categoryId);
            }
            $courses = $query->get();

            $data = $courses->map(function ($course) {
                return [
                    'id' => $course->id,
                    'name' => $course->course_name
                ];
            });
       
        return apiResponse($data, 'success' ,200);
        }catch(Exception $e){
            return apiResponse(false, $e->getMessage());
        }

    }

    public function getCategories()
    {
        $data = CourseCategory::query()
                ->select('id', 'category_name')
                ->whereStatus(CourseCategory::ACTIVE)
                ->get();
    
        return $data;
    }

    public function getCurrentParentStepWithCompleted($studentStepps, $maxStepId, $status)
    {
        $dcodeData = json_decode($studentStepps);
    
        // Find the step with $maxStepId
        $completedAll = false;
        $step = null;
        foreach ($dcodeData as $journeyStep) {
            if ($journeyStep->id == $maxStepId) {
                $step = $journeyStep;
                break;
            }
        }
    
        if ($step) {
            // If status is 1, find the parent step's sequence ID of the next parent step
            if ($status == 1) {
                // check if any other substep exist for this parent id
                $nextParentSequenceId = null;
                foreach ($dcodeData as $journeyStep) {
                    if ($journeyStep->parent_id === $step->parent_id && $journeyStep->sequence_id > $step->sequence_id) {
                        $nextParent = StudentDashboardJourneyStep::find($journeyStep->parent_id);
                        $nextParentSequenceId = $nextParent->sequence_id;
                        break;
                    }else{
                        if ($journeyStep->parent_id === null && $journeyStep->id > $step->parent_id) {
                            $nextParentSequenceId = $journeyStep->sequence_id;
                            break;
                        }
                    }
                }
                

                // $nextParentSequenceId = null;
                // foreach ($dcodeData as $journeyStep) {
                //     if ($journeyStep->parent_id === null && $journeyStep->sequence_id > $step->sequence_id) {
                //         $nextParentSequenceId = $journeyStep->sequence_id;
                //         break;
                //     }
                // }
                if($nextParentSequenceId == null){
                    $nextParentSequenceId = $this->calculateTotalParentSteps($dcodeData);  
                    dd('here');
                    $completedAll = true;    
                }
                dd('tete');
                // return $nextParentSequenceId;
                // return $data = [
                //     'nextParentSequenceId' => $nextParentSequenceId,
                //     'completedAll' => $completedAll,
                // ];
            } elseif ($status == 0) {
                // If status is 0, find the parent step's sequence ID of the current step
                if ($step->parent_id !== null) {
                    foreach ($dcodeData as $journeyStep) {
                        if ($journeyStep->id == $step->parent_id) {
                            return $journeyStep->sequence_id;
                        }
                    }
                } else {
                    return $step->sequence_id; // Return the current step's sequence ID if it's a parent step
                }
            }
        }
    
        // return null; // or default value if necessary
    }


    /**
     * @param int $stepId
     * This method is used to delete the drafted steps
     */

    public function deleteDraftedSteps(Request $request)
    {
        $data = $request->all();
        // return $data['id'];
        if(in_array(null, $data['id'])){
            return apiResponse(false, 'Drafted Steps not found', 404);
        }else{
            foreach($data['id'] as $id){
                $step = StudentDashboardJourneyStep::where('id' ,$id)->first();
                
                if($step && $step->is_published == StudentDashboardJourneyStep::NOT_PUBLISHED){
                if($step->parent_id == null){
                    $childSteps = StudentDashboardJourneyStep::where('parent_id', $data['id'])->get();
                    foreach($childSteps as $childStep){
                        $childStep->delete();
                    }
                }
                $step->delete();
            }
            }
            return apiResponse(true, 'Drafted Steps deleted successfully', 200);
        }
    }

     /**
      * @param array $data
      * @return array
      * This method is used to get parent's steps or inherit steps from parents
      */

      public function getParentSteps(Request $request)
      {
          $subjectId = $request->id;
          $subjectType = $request->type;

          $updatedSteps = [];
          $filters = $request->all();
  
          try {
          // first we get steps of child or self steps
          $selfSteps = StudentDashboardJourneyStep::where('stepable_id', $subjectId)
          ->where('type', $subjectType)
          ->where('is_published', StudentDashboardJourneyStep::IS_PUBLISHED)
          ->orderBy('sequence_id')
          ->orderBy('id')
          ->get();

          
          if($subjectType == StudentDashboardJourneyStep::TYPE_COURSE){
              $parentSteps = $this->getParentCategorySteps($subjectId);
          } elseif($subjectType == StudentDashboardJourneyStep::TYPE_CATEGORY){
              $parentSteps = $this->getAllCourseSteps();
          } else{
              $parentSteps = StudentDashboardJourneyStep::where('type', $subjectType)
              ->where('is_published', StudentDashboardJourneyStep::IS_PUBLISHED)
              ->where('stepable_id', null)
              ->orderBy('sequence_id')
              ->orderBy('id')
              ->get();
          }
           

          if($subjectType == StudentDashboardJourneyStep::TYPE_COURSE){
              if(!empty($parentSteps)){
                  $parentSteps->each(function ($step) {
                     if($step->reference_id != null){
                         $reference_id = StudentDashboardJourneyStep::where('id', $step->reference_id)
                                     ->where('type', StudentDashboardJourneyStep::TYPE_COURSE)
                                     ->where('stepable_id', null)
                                     ->first();
                        if($reference_id){
                            $step->reference_id = null;
                        }
                     }
                  });
              }
          }
          
  
          if($selfSteps->isEmpty())
          { 
              $parentSteps->each(function ($step) {
                  $step->is_editable = 'No';
              });
                  $rootSteps = $parentSteps->where('parent_id', null);
                  $formatedSteps = [];
                  // Loop through root steps and format each
                  foreach ($rootSteps as $rootStep) {
                      $formatedSteps[] = $this->formatStep($rootStep, $parentSteps);
                  }
  
                  $isDrafted = $this->isDraftedCheck($filters);
                  $isDrafted = $isDrafted > 0 ? 'Yes' : 'No';
  
                  $data = [
                      'type' => $this->stepType($filters['type']),
                      'is_draft' => (int)$filters['is_draft'],
                      'steps' => $formatedSteps,
                      'isDraftData' => $isDrafted,
                  ];
  
                  return apiResponse(
                      $data,
                      'Steps fetched successfully',
                      200
                  );
  
          }
          
          
          if($parentSteps->isEmpty() && $selfSteps->isEmpty()){
              $data = [];
              return apiResponse($data, 'No steps found', 200);
          }
  
          if($parentSteps->isEmpty()){
              // Find the root steps (those with parent_id null)
              $rootSteps = $selfSteps->where('parent_id', null);
      
              $formatedSteps = [];
              // Loop through root steps and format each
              foreach ($rootSteps as $rootStep) {
                  $formatedSteps[] = $this->formatStep($rootStep, $selfSteps);
              }
              
              $isDrafted = $this->isDraftedCheck($filters);
              $isDrafted = $isDrafted > 0 ? 'Yes' : 'No';
  
              $data = [
                  'type' => $this->stepType($filters['type']),
                  'is_draft' => (int)$filters['is_draft'],
                  'steps' => $formatedSteps,
                  'isDraftData' => $isDrafted,
              ];
  
              return apiResponse(
                  $data,
                  'Steps fetched successfully',
                  200
              );
          }
          
          if($parentSteps->isNotEmpty() && $selfSteps->isNotEmpty()){
              $parentSteps = $parentSteps->toArray();
              $selfStepsArray = $selfSteps->toArray();
              
              foreach ($selfStepsArray as $index => $selfStep) {
                if ($selfStep['reference_id'] !== null) {
                    $parentStep = collect($parentSteps)->firstWhere('id', $selfStep['reference_id']);
                    if ($parentStep) {
                        // Update selfStep with parentStep values except id, parent_id, reference_id, created_at, updated_at
                        foreach ($parentStep as $key => $value) {
                            if (!in_array($key, ['id', 'parent_id', 'reference_id', 'created_at', 'updated_at'])) {
                                $selfStepsArray[$index][$key] = $value;
                            }
                        }
                        // Ensure is_editable remains 'No' for referenced steps
                        $selfStepsArray[$index]['is_editable'] = 'No';
                    }
                } else {
                    // If reference_id is null, set is_editable to 'Yes'
                    $selfStepsArray[$index]['is_editable'] = 'Yes';
                }
            }
            
            
              
                  //get all the ids in parentSteps and check if any of these are not in selfSteps as reference id meanse there are new steps added in parent so we have to add those steps in updatedSteps and return 
                  $parentStepIds = array_column($parentSteps, 'id');
                  $selfStepReferenceIds = array_column($selfStepsArray, 'reference_id');
                  
                  // Add new parent steps to updated steps
                  $newParentSteps = array_filter($parentSteps , function ($step) use ($selfStepReferenceIds) {
                      return !in_array($step['id'], $selfStepReferenceIds);
                  });
  
                //   foreach ($newParentSteps as &$newParentStep) {
                //       $newParentStep['is_editable'] = 'No';
                //   }
                foreach ($newParentSteps as &$newParentStep) {
                    if ($newParentStep['parent_id'] != null) {
                    foreach ($selfStepsArray as $selfStep) {
                        if ($newParentStep['parent_id'] === $selfStep['reference_id']) {
                            $newParentStep['parent_id'] = $selfStep['id'];
                            $newParentStep['is_editable'] = 'No';
                            break;  // Exit inner loop once a match is found
                        }
                    }
                   }
                    $newParentStep['is_editable'] = 'No';
                }
                  
                //   return $newParentSteps;
  
                  // Add new parent steps to updated steps
                  $updatedSteps = array_merge($newParentSteps, $selfStepsArray);
                  
                  // Sort steps by sequence_id and build hierarchy
                  usort($updatedSteps, function ($a, $b) {
                      return $a['sequence_id'] <=> $b['sequence_id'];
                  });

                  $rootSteps = collect($updatedSteps)->where('parent_id', null);
                  
                  $formattedSteps = [];
                  foreach ($rootSteps as $rootStep) {
                      $formattedSteps[] = $this->formatStep((object)$rootStep, collect($updatedSteps));
                  }

                  
                  $isDrafted = $this->isDraftedCheck($request->all());
                  $isDrafted = $isDrafted > 0 ? 'Yes' : 'No';
  
                      $data = [
                          'type' => $this->stepType($subjectType),
                          'is_draft' => 0,  // Assuming there's no 'is_draft' filter in the new API
                          'steps' => $formattedSteps,
                          'isDraftData' => $isDrafted,
                      ];
  
                      return apiResponse($data, 'Steps fetched successfully', 200);
              }
  
          } catch (\Exception $e) {
              \Log::info("message" . $e->getMessage());
              return $e->getMessage();
          }
                  
      }

    public function getParentCategorySteps($courseId)
    {
        $categoryId = Course::find($courseId)->course_category_id;

        $parentCategorySteps = StudentDashboardJourneyStep::where('stepable_id', $categoryId)
            ->where('type', StudentDashboardJourneyStep::TYPE_CATEGORY)
            ->where('is_published', StudentDashboardJourneyStep::IS_PUBLISHED)
            ->get();
        // if steps are in parent category then return parent category steps else return all couses steps
        if(!empty($parentCategorySteps)){
            return $parentCategorySteps;
        }else{
            return StudentDashboardJourneyStep::where('type', StudentDashboardJourneyStep::TYPE_COURSE)
            ->where('is_published', StudentDashboardJourneyStep::IS_PUBLISHED)
            ->where('stepable_id', null)
            ->get();
        }

    }

    public function getAllCourseSteps()
    {
        return StudentDashboardJourneyStep::where('type', StudentDashboardJourneyStep::TYPE_COURSE)
            ->where('is_published', StudentDashboardJourneyStep::IS_PUBLISHED)
            ->where('stepable_id', null)
            ->get();
    }

    public function getCurrentSequenceId($studentId, $subjectType, $subjectId)
    {
        $studentCompletedSteps = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
        ->where('subject_id', $subjectId)
        ->where('subject_type', $subjectType)
        ->where('status', 1)
        ->pluck('step_parent_sequence_id')
        ->toArray();
        if(empty($studentCompletedSteps)){
            return 0;
        } else{
            return max($studentCompletedSteps);
        }


    }

    /**
     * @param int $subStepId
     * @param array $dcodeData
     * @param string $subjectType
     * @return String
     * This method will return current sub-step name
     */
    public function getCurrentSubStepName($studentStepps, $studentId, $subjectId, $subjectType)
    {
        $dcodeData = json_decode($studentStepps);
    
        // Find the sub-steps which are not hidden
        $step = null;
        $subSteps = [];
        foreach ($dcodeData as $journeyStep) {
            if($journeyStep->parent_id != null){
                if(isset($journeyStep->is_hide_for_old) && $journeyStep->is_hide_for_old == 1){     
                    $subSteps[] = [
                        'id' => $journeyStep->id,
                        'title' => $journeyStep->title,
                        'sequence_id' => $journeyStep->sequence_id,
                        'parent_id' => $journeyStep->parent_id,                    ];           
                }
            }
        }

        $totalSubSteps = count($subSteps);

        // find the completed steps of the student
        $completedSteps = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
        ->where('subject_id', $subjectId)
        ->where('subject_type', $subjectType)
        ->where('status', 1)
        ->pluck('step_id')
        ->toArray();

        $completedSubStepsCount = count($completedSteps);

        $subStepTitle = '';
        $parentId = 0;

        if($completedSubStepsCount == 0){
            $subStepTitle = $subSteps[0]['title'];
            $parentId = $subSteps[0]['parent_id'];
        } elseif($completedSubStepsCount == $totalSubSteps){
            $subStepTitle =  "All Completed";
            $parentId = 0;
        } else{
            foreach ($subSteps as $key => $subStep) {
                if(in_array($subStep['id'], $completedSteps)){
                    continue;
                } else{
                    $subStepTitle = $subStep['title'];
                    $parentId = $subStep['parent_id'];
                    break;
                }
            }
        }

        // get Parent Step's Sequence Id
        if($parentId != 0){
            $parentStep = StudentDashboardJourneyStep::where('id', $parentId)->first();
            $parentStepSequenceId = $parentStep->sequence_id;
        } else{
            $parentStepSequenceId = 'All Completed';
        }

        return [
            'subStepTitle' => $subStepTitle,
            'parentStepSequenceId' => $parentStepSequenceId
        ];
        
    }

    public function all_bootcamps_with_serch(): AnonymousResourceCollection
    {
        // $offset = request('offset') ?? 0;
        // $limit = request('limit') ?? 10;

        $query = Bootcamp::query()
            ->select(['id', 'name'])
            // ->whereDoesntHave('books')
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            );
        return SearchBootcampResource::collection(
            $query
                // ->offset($offset)
                // ->limit($limit)
                ->get()
        )->additional([
            'meta' => ['total' => $query->toBase()->getCountForPagination()]
        ]);
    }
}
