<?php

namespace Modules\Course\Http\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Http\Requests\TransferEnrollmentToNewCourseRequest;
use Modules\Course\Http\Resources\courseIndexForAssignmentLibraryResource;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseFaq\Http\Resources\CourseFaqResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;

trait CourseTrait
{
    private CourseRepositoryInterface $courseRepo;
    private CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo;
    private CourseMentorMappingRepositoryInterface $courseMentorMappingRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;

    public function __construct(
        CourseRepositoryInterface                 $courseRepo,
        CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo,
        CourseMentorMappingRepositoryInterface    $courseMentorMappingRepo,
        EnrollmentRepositoryInterface             $enrollmentRepo
    )
    {
        $this->courseRepo = $courseRepo;
        $this->courseEvaluatorMappingRepo = $courseEvaluatorMappingRepo;
        $this->courseMentorMappingRepo = $courseMentorMappingRepo;
        $this->enrollmentRepo = $enrollmentRepo;
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        $data = $this->courseRepo->searchCourses();
        if (!is_null(request('except'))) {
            $rejected = $data->reject(function ($item) {
                return $item['id'] == request('except');
            });
            return apiResponse($rejected->values()->all());
        }
        return apiResponse($data);
    }

    /**
     * @param $id
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function courseFaqs($id)
    {
        if (!($course = $this->courseRepo->findById($id))) {
            return apiResponse([], 'Course Not Found', 'error', 404);
        }
        return CourseFaqResource::collection($course->faqs()->paginate());
    }

    public function transferToOther(
        TransferEnrollmentToNewCourseRequest $request
    ): JsonResponse
    {
        // If the course is related to Enrollments then we will transfer it
        if (
            $this->courseRepo->findById($request->current_id)
                ?->enrollments->count() > 0
        ) {
            $this->enrollmentRepo->updateTheCourseIdToNewId(
                $request->current_id,
                $request->new_id
            );

            return apiResponse([], 'Enrollments updated with new course id');
        }
        return apiResponse([], 'Nothing to update');
    }

    /**
     * @return JsonResponse
     */
    public function searchCoursesWithArray(): JsonResponse
    {
        return apiResponse($this->courseRepo->searchCoursesWithArray());
    }

    public function courseIndexForAssignmentLibrary()
    {
        return courseIndexForAssignmentLibraryResource::collection($this->courseRepo->coursesWithCount());
    }
}
