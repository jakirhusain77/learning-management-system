<?php

namespace Modules\Course\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\Store;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\Course\Http\Traits\CourseTrait;
use Throwable;

class CourseController extends Controller
{
    use CourseTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return CourseResource::collection($this->courseRepo->allWithSearch());
    }

    /**
     * @param Store $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(Store $request): JsonResponse
    {
        $course = $this->createCourse($request);
        return apiResponse(
            [
                'course' => CourseResource::make(
                    $this->courseRepo->findById($course->id)
                )
            ],
            'Course created successfully',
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
            'Course updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->courseRepo->findById($id)) {
            return apiResponse([], 'Course Not Found', 'error', 404);
        }
        $this->courseRepo->delete($id);
        return apiResponse([], 'Course deleted successfully');
    }
}
