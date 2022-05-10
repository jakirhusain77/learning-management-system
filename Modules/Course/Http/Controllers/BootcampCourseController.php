<?php

namespace Modules\Course\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\Store;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\Course\Http\Resources\BootcampCourseResource;
use Modules\Course\Http\Traits\CourseTrait;
use Throwable;

class BootcampCourseController extends Controller
{
    use CourseTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return BootcampCourseResource::collection(
            $this->courseRepo->allWithSearch()
        );
    }

    /**
     * @param Store $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add(['course_type' => Course::BOOTCAMP_COURSE]);
        $course = $this->createCourse($request);
        return apiResponse(
            [
                'course' => CourseResource::make(
                    $this->courseRepo->findById($course->id)
                )
            ],
            'Bootcamp Course created successfully',
            statusCode: 201
        );
    }

    /**
     * @param Update $request
     * @param Course $course
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(Update $request, Course $course): JsonResponse
    {
        $this->updateCourse($request, $course);
        return apiResponse(
            [
                'course' => CourseResource::make($course->fresh())
            ],
            'Bootcamp Course updated successfully'
        );
    }
}
