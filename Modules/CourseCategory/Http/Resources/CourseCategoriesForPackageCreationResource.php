<?php

namespace Modules\CourseCategory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Course\Http\Resources\CourseForCategoryPackageCreationResource;

class CourseCategoriesForPackageCreationResource extends JsonResource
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
                    'deleted_at',
                    'status',
                    'parent_id',
                    'created_by',
                    'updated_by'
                ])
            ),
            'courses' => CourseForCategoryPackageCreationResource::collection(
                $this->courses
            ),
            'checked' => false
        ];
    }
}
