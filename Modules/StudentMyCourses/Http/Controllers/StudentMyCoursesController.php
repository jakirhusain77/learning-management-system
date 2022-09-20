<?php

namespace Modules\StudentMyCourses\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentMyCourses\Http\Resources\CourseListForFilterResource;
use Modules\StudentMyCourses\Http\Traits\StudentMyCoursesTrait;

class StudentMyCoursesController extends Controller
{
    use StudentMyCoursesTrait;

    /**
     * @return JsonResponse
     */
    public function courseListForFilter(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => CourseListForFilterResource::collection(
                auth('student')
                    ->user()
                    ?->enrollments()
                    ->where('status', '!=', Enrollment::PENDING)
                    ->when(
                        !is_null(request('courseId')),
                        fn(Builder $builder) => $builder->where(
                            'course_id',
                            request('courseId')
                        )
                    )
                    ->with([
                        'course' => function ($query) {
                            $query->select(['id', 'course_name']);
                        }
                    ])
                    ->groupBy(['course_id'])
                    ->get(['course_id'])
            )
        ]);
    }
}
