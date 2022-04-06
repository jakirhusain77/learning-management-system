<?php

namespace Modules\CourseCategory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Course\Http\Resources\CourseForCategoryTreeResource;

class CourseCategoryTreeResource extends JsonResource
{
    protected static $packageCourses;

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
            'courses' => CourseForCategoryTreeResource::customCollection(
                $this->courses,
                self::$packageCourses
            ),
            'checked' => $this->isChecked(
                $this->courses->pluck('id')->toArray()
            )
        ];
    }

    public static function customCollection(
        $resource,
        $data
    ): AnonymousResourceCollection {
        self::$packageCourses = $data;
        return parent::collection($resource);
    }

    /**
     * @param $courses
     * @return bool
     */
    private function isChecked($courses): bool
    {
        $matched = array_intersect($courses, self::$packageCourses->toArray());
        $diff = array_diff($courses, $matched);
        return count($diff) <= count($matched);
    }
}
