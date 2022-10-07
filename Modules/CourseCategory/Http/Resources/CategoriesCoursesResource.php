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
                Arr::only(parent::toArray($request), ['id', 'course_name'])
            ),
            'number_of_students' => $this->enrollments_count,

            'submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->student_assignments_count,
                $this->submitted_student_assignments
            ),

            'number_of_students_submitted_assignments' =>
                $this->number_of_students_submitted_assignments,
            'students_submitted_assignments_percentage' => $this->calculateThePercentage(
                $this->number_of_students_who_have_student_assignments,
                $this->number_of_students_submitted_assignments
            ),
            'number_of_students_where_submitted_assignments_is_40_or_above' => $this->enrollments
                ->filter(function ($value, $key) {
                    if ($value['student_assignments_count'] !== 0) {
                        return ($value['submitted_assignments_count'] /
                            $value['student_assignments_count']) *
                            100 >=
                            40;
                    }
                })
                ->count(),
            'percentage_of_where_students_submitted_assignments_is_40_or_above' => $this->calculateThePercentage(
                $this->enrollments_count,
                $this->enrollments
                    ->filter(function ($value, $key) {
                        if ($value['student_assignments_count'] !== 0) {
                            return ($value['submitted_assignments_count'] /
                                $value['student_assignments_count']) *
                                100 >=
                                40;
                        }
                    })
                    ->count()
            ),
            'number_of_students_submitted_assignments_is_zero' => $this->enrollments
                ->filter(function ($value, $key) {
                    return $value['student_assignments_count'] ===
                        $value['un_submitted_assignments_count'];
                })
                ->count(),
            'percentage_of_where_students_submitted_assignments_is_zero' => $this->calculateThePercentage(
                $this->enrollments_count,
                $this->enrollments
                    ->filter(function ($value, $key) {
                        return $value['student_assignments_count'] ===
                            $value['un_submitted_assignments_count'];
                    })
                    ->count()
            ),
            'number_of_students_submitted_excluding_package_assignments_is_zero' => $this->enrollments
                ->whereNull('package_id')
                ->whereNotNull('batch_id')
                ->filter(function ($value, $key) {
                    return $value['student_assignments_count'] ===
                        $value['un_submitted_assignments_count'];
                })
                ->count(),
            'percentage_of_where_students_submitted_excluding_package_assignments_is_zero' => $this->calculateThePercentage(
                $this->enrollments
                    ->whereNull('package_id')
                    ->whereNotNull('batch_id')
                    ->count(),
                $this->enrollments
                    ->whereNull('package_id')
                    ->whereNotNull('batch_id')
                    ->filter(function ($value, $key) {
                        return $value['student_assignments_count'] ===
                            $value['un_submitted_assignments_count'];
                    })
                    ->count()
            )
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
        return round(($value / $total) * 100, 2);
    }
}
