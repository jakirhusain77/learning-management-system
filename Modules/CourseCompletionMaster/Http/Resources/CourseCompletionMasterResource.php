<?php

namespace Modules\CourseCompletionMaster\Http\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\Class\Entities\ClassParticipants;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Enrollment\Entities\Enrollment;
use Modules\ProjectManagement\Repositories\Classes\ProjectRepository;
use Modules\Result\Http\Resources\ResultResource;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;

class CourseCompletionMasterResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'current_percent',
                    'is_certified',
                    'course_expiry_date',
                    'bootcamp_name',
                    'mcq_completed',
                    'mcq_score',
                    
                    

                ])
            ),
            'enrollment_type' => $this->get_enrollment_type($this),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'enrollment_at' => $this->enrollment_code_created_at,
            'student' => $this->student->only(
                'id',
                'full_name',
                'email',
                'phone',
            ),
            'course' => $this->course->only(['id', 'course_name']),
            'batch' => $this->batch?->only(['id', 'batch_date']),
            'submission_subjective_exercise' => $this->get_submission_subjective_exercise(app(CourseCompletionMasterController::class)->getSubjectiDoneByStudent($this->student->id, $this->id), $this->subjectiveOutOf($this->passing_criteria)),
            'submission_written_exercies'   => $this->get_submission_written_exercise(
                $this->id,
                $this->student_id,
                $this->totalWittenExercisesCompleted($this->student_id, $this->id,$this->bootcamp_id),
                $this->writtenOutOf($this->passing_criteria) ?? 0,
            ),
            'project_id' => app(
                ProjectRepository::class
            )->projectWithSpecificCourseAndBatch(
                $this->course_id,
                $this->batch_id
            )?->id,
            'mcq_valid' => $this->mcqValid($this->passing_criteria) ?? 'N',
            // 'completed' => $this->completed ? 'Y' : 'N',
            'completed' => $this->getCompleted($this->completed, $this->mcq_completed, $this->passing_criteria),
            // 'written_done_by_student' => app(
            //     CourseCompletionMasterController::class
            // )->getWrittenDoneByStudent($this->student->id, $this->id),
            
            // 'written_done_by_student' => $this->totalWittenExercisesCompleted($this->student_id, $this->id,$this->bootcamp_id),

            // 'subjective_done_by_student' => app(
            //     CourseCompletionMasterController::class
            // )->getSubjectiDoneByStudent($this->student->id, $this->id),
            // 'written_out_of' =>
            //     $this->writtenOutOf($this->passing_criteria) ?? 0,
            // 'written_pass_percent' =>
            //     $this->writtenPassPercent($this->passing_criteria) ?? 0,
            // 'subjective_out_of' =>
            //     $this->subjectiveOutOf($this->passing_criteria) ?? 0,
            // 'subjective_pass_percent' =>
            //     $this->PassPercent($this->passing_criteria) ?? 0,
            // 'total_percent_got' => $this->totalGotPercent(
            //     $this->subjective_passing_percent,
            //     $this->written_passing_percent
            // ),
            // 'total_pass_percent' =>
            //     $this->totalPassPercent($this->passing_criteria) ?? 0,
            'class_details' => app(CourseCompletionMasterController::class)->getClassDetailsForListing($this->student_id,$this->course_id,$this->batch_id),
            'more_info' => $this->moreTips(
                $this->id,
                $this->student_id,
                $this->bootcamp_id,
                app(CourseCompletionMasterController::class)->getSubjectiDoneByStudent($this->student->id, $this->id),
                $this->totalWittenExercisesCompleted($this->student_id, $this->id,$this->bootcamp_id),
                $this->subjectiveOutOf($this->passing_criteria) ?? 0,
                $this->writtenOutOf($this->passing_criteria) ?? 0,
                $this->subjective_passing_percent,
                $this->written_passing_percent,
                $this->PassPercent($this->passing_criteria) ?? 0,
                $this->writtenPassPercent($this->passing_criteria) ?? 0,
                $this->totalGotPercent(
                    $this->subjective_passing_percent,
                    $this->written_passing_percent
                ),
                $this->totalPassPercent($this->passing_criteria) ?? 0
            )
            
        ];
    }

    private function get_submission_written_exercise($enrollment_id, $student_id, $writtenDoneByStudent,$writtenOutOf){
        // CHECK IF BOOTCAMP ENROLLMENT
        $bootcamp_enrollment = Enrollment::where('id', $enrollment_id)->first();
        $writing_course_enrollment = null;
        if($bootcamp_enrollment->bootcamp_id != null){
            $bootcamp_id = $bootcamp_enrollment->bootcamp_id;
            $writing_course_enrollment = Enrollment::query()
                                        ->when(
                                            $bootcamp_id,
                                            fn(Builder $builder) => $builder->whereRelation(
                                                'course',
                                                fn(Builder $builder) => $builder->whereRelation(
                                                    'category',
                                                    'course_category_id',
                                                    8
                                                )
                                            )
                                        )
                                        ->where('student_id', $student_id)
                                        ->where('bootcamp_id', $bootcamp_id)
                                        ->first();
        }
        if($writing_course_enrollment){
            $writing_pass_criteria = $writing_course_enrollment->passing_criteria;
            if(isset($writing_pass_criteria)){
                $writtenOutOf = $this->writtenOutOf($writing_pass_criteria) ?? 0;
                $writtenDoneByStudent = $this->totalWittenExercisesCompleted($writing_course_enrollment->student_id, $writing_course_enrollment->id,$writing_course_enrollment->bootcamp_id);
                $writtenPassingPercent = $writing_course_enrollment->written_passing_percent ?? 0;
                $writtenePassingCriteria = $this->writtenPassPercent($writing_pass_criteria) ?? 0;
                $totalGotPercent = $this->totalGotPercent(
                    $this->subjective_passing_percent,
                    $writing_course_enrollment->written_passing_percent
                );
            } else{
                $writtenOutOf = 0;
                $writtenDoneByStudent = 0;
                $writtenPassingPercent = null;
                $writtenePassingCriteria = null;
            }
        }
        if($writtenOutOf <= 0){
            return '0/0(0.00%)';
        }
        $percentage = round(($writtenDoneByStudent/$writtenOutOf)*100, 2);
        return $writtenDoneByStudent . '/' . $writtenOutOf . '(' . $percentage . '%)';
    }

    private function get_submission_subjective_exercise($subjective_done, $subjective_out_of){
        if($subjective_out_of <= 0){
            return '0/0(0.00%)';
        }
        $percentage = round(($subjective_done/$subjective_out_of)*100, 2);
        return $subjective_done . '/' . $subjective_out_of . '(' . $percentage . '%)';
    }

    private function getCompleted($completed, $mcq_completed, $passing_criteria){
        if(!is_null($passing_criteria)){
            $passing_criteria_decode = json_decode($passing_criteria);
            $passing_criteria = $passing_criteria_decode[0]->lms_mcq ?? 'N';
        } else{
            $passing_criteria = 'N';
        }

        if ($completed == 1 && $mcq_completed == 0 && ($passing_criteria == 1 || $passing_criteria == 'Y')) {
            return 'Student has completed pass criteria,Check LMS MCQ status & Confirm';
        } elseif ($completed == 1 && $mcq_completed == 1 && ($passing_criteria == 1 || $passing_criteria == 'Y')) {
            return 'Completed';
        }  elseif ($completed == 1 && $mcq_completed == 0 && ($passing_criteria == 0 || $passing_criteria == 'N')) {
            return 'Completed';
        } else {
            return 'Not Completed';
        }
    }

    private function get_enrollment_type($enrollment)
    {
        if($enrollment->type == Enrollment::PACKAGE_BATCH_ENROLLMENT){
            return 'Package With Batch';
        }
        if($enrollment->bootcamp_id == null && $enrollment->bootcamp_name == null && $enrollment->package_id == null){
            return 'Standard';
        }
        if($enrollment->bootcamp_id == null && $enrollment->bootcamp_name == null){
            return 'Package';
        }
        return 'Bootcamp';
    }

    private function moreTips(
        $enrollment_id,
        $student_id,
        $bootcamp_id,
        $subjectiveDoneByStudent,
        $writtenDoneByStudent,
        $subjectiveOutOf,
        $writtenOutOf,
        $subjectivePassingPercent,
        $writtenPassingPercent,
        $subjectivePassingCriteria,
        $writtenePassingCriteria,
        $totalGotPercent,
        $totalPassPercent
        )
    {
        // CHECK IF BOOTCAMP ENROLLMENT
        $bootcamp_enrollment = Enrollment::where('id', $enrollment_id)->first();
        $writing_course_enrollment = null;
        if($bootcamp_enrollment->bootcamp_id != null){
            $bootcamp_id = $bootcamp_enrollment->bootcamp_id;
            $writing_course_enrollment = Enrollment::query()
                                        ->when(
                                            $bootcamp_id,
                                            fn(Builder $builder) => $builder->whereRelation(
                                                'course',
                                                fn(Builder $builder) => $builder->whereRelation(
                                                    'category',
                                                    'course_category_id',
                                                    8
                                                )
                                            )
                                        )
                                        ->where('student_id', $student_id)
                                        ->where('bootcamp_id', $bootcamp_id)
                                        ->first();
        }
        if($writing_course_enrollment){
            $writing_pass_criteria = $writing_course_enrollment->passing_criteria;
            if(isset($writing_pass_criteria)){
                $writtenOutOf = $this->writtenOutOf($writing_pass_criteria) ?? 0;
                $writtenDoneByStudent = $this->totalWittenExercisesCompleted($writing_course_enrollment->student_id, $writing_course_enrollment->id,$writing_course_enrollment->bootcamp_id);
                $writtenPassingPercent = $writing_course_enrollment->written_passing_percent ?? 0;
                $writtenePassingCriteria = $this->writtenPassPercent($writing_pass_criteria) ?? 0;
                $totalGotPercent = $this->totalGotPercent(
                    $this->subjective_passing_percent,
                    $writing_course_enrollment->written_passing_percent
                );
            } else{
                $writtenOutOf = null;
                $writtenDoneByStudent = null;
                $writtenPassingPercent = null;
                $writtenePassingCriteria = null;
            }
        }
        $data= '';

        if($subjectiveOutOf > 0){
            $data .= 'Subjective exercises completed '.$subjectiveDoneByStudent.'. Where as the passing criteria need to submit '.$subjectiveOutOf.'<br>';
            $data .= 'Current percentage of total score is '.$subjectivePassingPercent.'% where as the passing criteria is '.$subjectivePassingCriteria.'%.<br>';
        }

        if($writtenOutOf > 0){
            $data .= 'Written exercise completed '.$writtenDoneByStudent.'. Where as the passing criteria need to submit '.$writtenOutOf.'<br>';
            $data .= 'Current percentage of written score is '.$writtenPassingPercent.'% where as the passing criteria is '.$writtenePassingCriteria.'%.<br>';
        }

        if($writtenOutOf > 0 && $subjectiveOutOf > 0){
            $data .= 'Current percentage of total score is '.$totalGotPercent.'% where as the passing criteria is '.$totalPassPercent.'%';
        }

        return $data;

    }

    private function totalWittenExercisesCompleted($student_id, $enrollment_id, $bootcamp_id)
    {
        $data = 0;
        if($bootcamp_id !== null){
            $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent($student_id, $enrollment_id, $bootcamp_id);
        
            return $data;
        }
        
        $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent($student_id, $enrollment_id) ;

        return $data;
    }


    private function mcqValid($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (isset($criteria[0]['lms_mcq']) && ($criteria[0]['lms_mcq'] == 'Y' || $criteria[0]['lms_mcq'] == 1)) {
            return 'Y';
        }
    }

    private function totalGotPercent($subjective = 0, $written = 0)
    {
        if($subjective > 0 && $written <= 0){
            return $subjective;
        }
        if($subjective <= 0 && $written > 0){
            return $written;
        }
        return ($subjective + $written) / 2;
    }

    private function writtenOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['totalWrittenAssignment']) &&
            $criteria[0]['totalWrittenAssignment'] != ''
        ) {
            return $criteria[0]['totalWrittenAssignment'];
        }
    }

    private function PassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['subjectivePassPercent']) &&
            $criteria[0]['subjectivePassPercent'] != ''
        ) {
            return $criteria[0]['subjectivePassPercent'];
        }
    }

    private function writtenPassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['wittenPassPercent']) &&
            $criteria[0]['wittenPassPercent'] != ''
        ) {
            return $criteria[0]['wittenPassPercent'];
        }
    }

    private function totalPassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['minTotalPassPercent']) &&
            $criteria[0]['minTotalPassPercent'] != ''
        ) {
            return $criteria[0]['minTotalPassPercent'];
        }
    }

    private function subjectiveOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['minSubjectiveAssignment']) &&
            $criteria[0]['minSubjectiveAssignment'] != ''
        ) {
            return $criteria[0]['minSubjectiveAssignment'];
        }
    }
}
