<?php

namespace Modules\Course\Http\Controllers;

use App\Http\Resources\ActivityLogResource;
use App\Traits\ActivationAndDeactivationProcess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\Store;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\Course\Http\Traits\CourseTrait;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseInstructorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Spatie\Activitylog\Models\Activity;
use Throwable;
use Modules\Course\Jobs\BootcampCSVDownloadStart;

class BootcampCourseController extends Controller
{
    use CourseTrait, ActivationAndDeactivationProcess;

    public function __construct(
        protected CourseRepositoryInterface $courseRepo,
        protected CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo,
        protected CourseInstructorMappingRepositoryInterface $courseInstructorMappingRepo,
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
     * @param Request $request
     * @return JsonResponse
     */
    public function changeStatus(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'courses_ids' => ['required', 'array'],
            'courses_ids.*' => ['exists:courses,id'],
            'comment' => ['required', 'string'],
            'status' => ['required', 'in:activate,deactivate']
        ])->validate();

        if ($request['status'] === 'deactivate') {
            Course::query()
                ->whereIn('id', $request['courses_ids'])
                ->update(['status' => Course::STATUS_PENDING]);

            // Deactivate Users
            $this->addActivityLogsAndComments(
                $request['courses_ids'],
                $request,
                'bootcamp_course_activation_and_deactivation',
                Course::class,
                'bootcamp course deactivated',
                0
            );

            return apiResponse(
                [],
                'courses deactivated successfully',
                statusCode: 200
            );
        }

        Course::query()
            ->whereIn('id', $request['courses_ids'])
            ->update(['status' => Course::STATUS_ACTIVE]);

        // Activate Users
        $this->addActivityLogsAndComments(
            $request['courses_ids'],
            $request,
            'bootcamp_course_activation_and_deactivation',
            Course::class,
            'bootcamp course activated',
            1
        );

        return apiResponse(
            [],
            'courses activated successfully',
            statusCode: 200
        );
    }

    /**
     * @param Course $course
     * @return mixed
     */
    public function activityLogs(Course $course): mixed
    {
        $rows = 15;
        $columns = ['*'];
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::forSubject($course)
            ->with([
                'causer' => function ($query) {
                    $query->select('id', 'full_name');
                }
            ])
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityLogResource::collection(
            $paginator
        )->additional([
            'meta' => [
                'next_page_url' => $paginator->nextPageUrl(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'range' => [
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total()
                ]
            ]
        ]);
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

    public function exportBootcampCourse(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();
        BootcampCSVDownloadStart::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');
        return apiResponse('', 'Bootcamp course Csv file exporting started');
    }
}
