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
            'number_of_students' => $this->enrollments->count(),
            'number_of_submitted_assignments' => $this->calculateThePercentageOfSubmittedAssignment(
                $this->student_assignments->count(),
                $this->student_assignments
                    ->whereIn('status', [
                        StudentAssignment::STATUS_SUBMITTED,
                        StudentAssignment::STATUS_EVALUATED
                    ])
                    ->count()
            )
        ];
    }

    /**
     * @param $total
     * @param $submitted
     * @return float|int
     */
    private function calculateThePercentageOfSubmittedAssignment(
        $total,
        $submitted
    ): float|int {
        if ($total <= 0) {
            return 0;
        }
        return ($submitted / $total) * 100;
    }
}
