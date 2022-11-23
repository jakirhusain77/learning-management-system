<?php

namespace Modules\BookMaster\Http\Resources;

use App\Models\User;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Enrollment\Entities\Enrollment;

class BookMasterResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'book_name',
                    'sku',
                    'is_sent'
                ])
            ),
            'book_courses' => $this->getCourse($this->courses)
        ];
    }

    private function getCourse($book_courses){
        $courses = [];
        foreach($book_courses as $course){
            array_push($courses, [
                'id'            => $course->id,
                'course_name'   => $course->course_name
            ]);
        }
        return $courses;
    }
}
