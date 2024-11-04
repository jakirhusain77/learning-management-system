<?php

namespace Modules\Course\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\Store;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\Course\Http\Traits\CourseTrait;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseInstructorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Course\Exports\CourseExport;
use Modules\Course\Jobs\SendCourseCSVEmail;
use Modules\Course\Jobs\AssignmentLibraryCSVDownload;
use Maatwebsite\Excel\Facades\Excel;

class CourseController extends Controller
{
    use CourseTrait;
    use ActivityLog;

    public function __construct(
        protected CourseRepositoryInterface $courseRepo,
        protected CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo,
        protected CourseMentorMappingRepositoryInterface $courseMentorMappingRepo,
        protected CourseInstructorMappingRepositoryInterface $courseInstructorMappingRepo,
        protected EnrollmentRepositoryInterface $enrollmentRepo,
        protected StudentAssignmentRepositoryInterface $studentAssignmentRepo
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
            $this->courseRepo->allWithSearch(
                ['*'],
                [
                    'evaluators.user',
                    'mentors.user',
                    'instructors.user',
                    'category',
                    'defaultEvaluator',
                    'defaultWritingEvaluator',
                    'creator',
                    'updater',
                    'freelancer',
                    'placement',
                    'studentWritingCoach',
                    'studentCoach',
                    'criteria',
                    'defaultInstructor',
                    'mockQuestions'
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total_course' => $this->courseRepo->total_course(),
                'total_active' => $this->courseRepo->total_active(),
                'total_deactive' => $this->courseRepo->total_deactive(),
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
        $this->addOrUpdateQuestions($request);

        $actionBy = auth()->user();
        activity()
            ->on($course)
            ->by($actionBy)
            ->withProperties([
                'course_name' => $course->course_name,
                'category_name' => $course->category->category_name,
                'default_subjective_evaluator' => $course->defaultEvaluator?->first_name,
                'default_written_evaluator_id' => $course->defaultWritingEvaluator?->first_name,
                'duration_days' => $course->duration_days,
                'evaluator' => $course->user?->first_name
            ])
            ->event('Course Updated')
            ->log("The course has been updated by: {$actionBy->full_name}, course details was [ Course Name: {$course->course_name}, Course Category: {$course->category->category_name}, Duration Days: {$course->duration_days}, Default Subjective Evaluator: {$course->defaultEvaluator?->first_name}, Default Written Evaluator: {$course->defaultWritingEvaluator?->first_name}, Evaluator:{$course->user?->first_name}]");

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
        $actionBy = auth()->user();
        $course = $this->courseRepo->findById($id);
        activity()
            ->on($course)
            ->by($actionBy)
            ->withProperties([
                'course_id' => $course->id
            ])
            ->event('Course Deleted')
            ->log('Course');
        $this->courseRepo->delete($id);
        return apiResponse([], 'Course deleted successfully');
    }
    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();
        SendCourseCSVEmail::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');
        return apiResponse('', 'Courses Csv file exporting started');
    }

    public function exportAssignmentLibrary(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();
        AssignmentLibraryCSVDownload::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');
        return apiResponse('', 'Assignment-library Csv file exporting started');
    }
}
