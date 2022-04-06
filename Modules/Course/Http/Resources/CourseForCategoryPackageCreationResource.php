<?php

namespace Modules\Course\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class CourseForCategoryPackageCreationResource extends JsonResource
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
                    'created_at',
                    'updated_at',
                    'added_by',
                    'deleted_at',
                    'updated_by',
                    'course_category_id',
                    'default_evaluator_id',
                    'student_coach_id',
                    'default_written_evaluator_id',
                    'freelance_id',
                    'placement_id',
                    'duration_days',
                    'status',
                    'student_writing_coach_id',
                    'created_by'
                ])
            ),
            'checked' => false
        ];
    }
}
