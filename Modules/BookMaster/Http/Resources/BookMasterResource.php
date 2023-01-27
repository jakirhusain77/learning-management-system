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
                    'name',
                    'sku',
                    'is_send_able'
                ])
            ),
            'book_courses' => $this->getBookCourse($this->course_book),
            // 'book_courses' => $this->getCourse($this->courses)
        ];
    }

    private function getBookCourse($course_book){
        $result = [];
        foreach($course_book as $value){
            $course = Course::where('id', $value->course_id)->first();
            array_push($result, [
                'id'                    => $course->id,
                'course_name'           => $course->course_name,
                'delivery_start_date'   => $value->delivery_start_date
            ]);
        }
        return $result;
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
