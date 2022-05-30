<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\StudentDashboard\Http\Controllers\StudentDashboardController;
use Modules\StudentProfile\Http\Controllers\StudentProfileController;
use Modules\Student\Entities\Student;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Illuminate\Database\Eloquent\Builder;


class TopperListResource extends JsonResource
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
                    'assignment_id'
                ])
            ),
            // '0' => $this->getCourseBatch($this->student_assignment),
            // 'list' => $this->getListData(),
            // 'studentPositions' => '',
            // 'full_name' => $this->getName($this->student),
            // 'sum' => $this->resultExerciseScores->sum('obtain_marks'),
            // 'count' => count($this->resultExerciseScores),
            // 'course_name' => $this->getCourse($this->student_assignment),
            // 'batch_name' => $this->getBatch($this->student_assignment)
            // 'data' => app(StudentDashboardController::class)->getEnollmentment($this->course_id, $this->batch_id),
            // 'a' => $this->batch,
            // 'enrollment' => $this->enrollmentQuestionAnswers,
            // 'enrollment'            => app(StudentProfileController::class)->getQuestionAnswer($this->enrollmentQuestionAnswers),
        ];
    }

    private function getListData(){
        $count = count($this->resultExerciseScores);
        $details = [
            'batch_name' => $this->getBatch($this->student_assignment),
            'cnt' => $count,
            'course_name' => $this->getCourse($this->student_assignment),
            'full_name' => $this->getName($this->student),
            'id' => '',
            'status' => '',
            'sum' => $this->resultExerciseScores->sum('obtain_marks')
        ];

        $results = [
            'cnt' => $count,
            'details' => $details
        ];
        return $results;
    }

    private function getCourseBatch($student_assignment){
        $course = Course::query()
                ->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'id',
                        $student_assignment->enrollment_id
                    )
                )
                ->first();
        $batch = CourseBatch::query()
                ->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'id',
                        $student_assignment->enrollment_id
                    )
                )
                ->first();
        $course_batch = [
            'batch_name_id' => $batch->id,
            'course_name_id' => $course->id
        ];
        return $course_batch;
    }

    private function getCourse($student_assignment){
        $course = Course::query()
                ->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'id',
                        $student_assignment->enrollment_id
                    )
                )
                ->first();
        return $course->course_name;
    }

    private function getBatch($student_assignment){
        $batch = CourseBatch::query()
                ->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'id',
                        $student_assignment->enrollment_id
                    )
                )
                ->first();
        return $batch->batch_date;
        $string ='';
        foreach($course as $val){
            $string .= $val['course_name']. ",";
        }
   
        return substr($string,0,-1);
    }

    private function getName($student){
        $student = Student::query()
                ->where('id', $student->id)
                ->get('full_name')->toArray();
        $string ='';
        foreach($student as $val){
            $string .= $val['full_name']. ",";
        }
   
        return substr($string,0,-1);
    }
}
