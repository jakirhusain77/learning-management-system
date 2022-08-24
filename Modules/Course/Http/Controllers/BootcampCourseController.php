<?php

namespace Modules\Course\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\Store;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\Course\Http\Traits\CourseTrait;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Throwable;

class BootcampCourseController extends Controller
{
    use CourseTrait;

    public function __construct(
        protected CourseRepositoryInterface $courseRepo,
        protected CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo,
        protected CourseMentorMappingRepositoryInterface $courseMentorMappingRepo
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return CourseResource::collection(
            $this->courseRepo->bootcampCourse(count: $rows)
        )->additional([
            'meta' => [
                'total' => $this->courseRepo->total_course_bootcamp(),
                'total_assignment' => $this->courseRepo->total_course_bootcamp(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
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

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->courseRepo->allWithSearchBootcampCourseWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->courseRepo->allWithSearchBootcampCourseCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->courseRepo->allWithSearchBootcampCourseCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }
}
