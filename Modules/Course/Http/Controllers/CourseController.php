<?php

namespace Modules\Course\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Course\Http\Requests\Store;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseFaq\Http\Resources\CourseFaqResource;

class CourseController extends Controller
{
    private CourseRepositoryInterface $courseRepo;
    private CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo;
    private CourseMentorMappingRepositoryInterface $courseMentorMappingRepo;

    public function __construct(
        CourseRepositoryInterface $courseRepo,
        CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo,
        CourseMentorMappingRepositoryInterface $courseMentorMappingRepo
    ) {
        $this->courseRepo = $courseRepo;
        $this->courseEvaluatorMappingRepo = $courseEvaluatorMappingRepo;
        $this->courseMentorMappingRepo = $courseMentorMappingRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return CourseResource::collection($this->courseRepo->all());
    }

    /**
     * @param Store $request
     * @return JsonResponse
     * @throws \Throwable
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $course = DB::transaction(function () use ($request) {
            $course = $this->courseRepo->create(
                $request->only([
                    'status',
                    'course_name',
                    'course_category_id',
                    'duration_days',
                    'default_evaluator_id',
                    'default_written_evaluator_id',
                    'student_coach_id',
                    'student_writing_coach_id',
                    'freelance_id',
                    'placement_id',
                    'created_by'
                ])
            );
            if ($request->has('evaluators')) {
                foreach ($request->evaluators as $evaluator) {
                    $this->courseEvaluatorMappingRepo->create([
                        'course_id' => $course->id,
                        'evaluator_id' => $evaluator
                    ]);
                }
            }
            if ($request->has('mentors')) {
                foreach ($request->mentors as $mentor) {
                    $this->courseMentorMappingRepo->create([
                        'course_id' => $course->id,
                        'mentor_id' => $mentor
                    ]);
                }
            }
            return $course;
        });
        return $this->apiResponse(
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
     * @param $id
     * @return JsonResponse
     * @throws \Throwable
     */
    public function update(Update $request, $id): JsonResponse
    {
        if (!$this->courseRepo->findById($id)) {
            return $this->apiResponse([], 'Course Not Found', 'error', 404);
        }

        $request->request->add(['updated_by' => auth()->user()->id]);
        $course = DB::transaction(function () use ($id, $request) {
            $this->courseRepo->update(
                $id,
                $request->only(
                    'status',
                    'course_name',
                    'course_category_id',
                    'duration_days',
                    'default_evaluator_id',
                    'default_written_evaluator_id',
                    'student_coach_id',
                    'student_writing_coach_id',
                    'freelance_id',
                    'placement_id',
                    'updated_by'
                )
            );
            if ($request->has('evaluators')) {
                $allEvaluators = $this->courseEvaluatorMappingRepo->allWithSpecificCourseWithOutPagination(
                    $id,
                    ['id']
                );
                foreach ($allEvaluators as $evaluator) {
                    $this->courseEvaluatorMappingRepo->delete($evaluator->id);
                }
                foreach ($request->evaluators as $evaluator) {
                    $this->courseEvaluatorMappingRepo->create([
                        'course_id' => $id,
                        'evaluator_id' => $evaluator
                    ]);
                }
            }
            if ($request->has('mentors')) {
                $allMentors = $this->courseMentorMappingRepo->allWithSpecificCourseWithOutPagination(
                    $id,
                    ['id']
                );
                foreach ($allMentors as $mentor) {
                    $this->courseMentorMappingRepo->delete($mentor->id);
                }
                foreach ($request->mentors as $mentor) {
                    $this->courseMentorMappingRepo->create([
                        'course_id' => $id,
                        'mentor_id' => $mentor
                    ]);
                }
            }
        });
        return $this->apiResponse(
            [
                'course' => CourseResource::make(
                    $this->courseRepo->findById($id)
                )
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
            return $this->apiResponse([], 'Course Not Found', 'error', 404);
        }
        $this->courseRepo->delete($id);
        return $this->apiResponse([], 'Course deleted successfully');
    }

    /**
     * @param $id
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function courseFaqs($id)
    {
        if (!($course = $this->courseRepo->findById($id))) {
            return $this->apiResponse([], 'Course Not Found', 'error', 404);
        }
        return CourseFaqResource::collection($course->faqs()->paginate());
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->courseRepo->searchCourses());
    }

    /**
     * @return JsonResponse
     */
    public function searchCoursesWithArray(): JsonResponse
    {
        return $this->apiResponse($this->courseRepo->searchCoursesWithArray());
    }
}
