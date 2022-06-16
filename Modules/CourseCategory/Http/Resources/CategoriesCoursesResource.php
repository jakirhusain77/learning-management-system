<?php

namespace Modules\CourseCategory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\StudentAssignment\Entities\StudentAssignment;

class CategoriesCoursesResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'id',
                    'student_assignments',
                    'enrollments',
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by'
                ])
            ),
            'number_of_students' => ($studentCount = $this->enrollments->count()),

            'number_of_submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->student_assignments->count(),
                $this->student_assignments
                    ->where('status', '=', StudentAssignment::STATUS_SUBMITTED)
                    ->count()
            ),

            'number_of_students_submitted_assignments' => $this->enrollments()
                ->whereRelation(
                    'studentAssignments',
                    'status',
                    '=',
                    StudentAssignment::STATUS_SUBMITTED
                )
                ->count(),
            'number_of_students_submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->enrollments()
                    ->whereHas('studentAssignments')
                    ->count(),
                $this->enrollments()
                    ->whereRelation(
                        'studentAssignments',
                        'status',
                        '=',
                        StudentAssignment::STATUS_SUBMITTED
                    )
                    ->count()
            ),
            'number_of_students_submitted_assignments_is_zero' => $this->enrollments()
                ->whereRelation(
                    'studentAssignments',
                    'status',
                    '=',
                    StudentAssignment::STATUS_ACTIVE
                )
                ->count()
        ];
    }

    /**
     * @param $total
     * @param $value
     * @return float|int
     */
    private function calculateThePercentage($total, $value): float|int
    {
        if ($total <= 0) {
            return 0;
        }
        return ($value / $total) * 100;
    }
}
