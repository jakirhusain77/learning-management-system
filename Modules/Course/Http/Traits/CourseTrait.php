<?php

namespace Modules\Course\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\TransferEnrollmentToNewCourseRequest;
use Modules\Course\Http\Resources\CourseBatchesResource;
use Modules\Course\Http\Resources\courseIndexForAssignmentLibraryResource;
use Modules\Course\Http\Resources\CourseMentorsMappingResource;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseFaq\Http\Resources\CourseFaqResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Throwable;

trait CourseTrait
{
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
    ): JsonResponse {
        // If the course is related to Enrollments then we will transfer it
        if (
            $this->courseRepo
                ->findById($request->current_id)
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

    /**
     * @return AnonymousResourceCollection
     */
    public function courseIndexForAssignmentLibrary(): AnonymousResourceCollection
    {
        return courseIndexForAssignmentLibraryResource::collection(
            $this->courseRepo->coursesWithAssignmentCount()
        );
    }

    /**
     * @throws Throwable
     */
    public function createCourse($request)
    {
        if (auth()->user()) {
            $request->request->add(['created_by' => auth()->user()->id]);
        } else {
            $request->request->add(['created_by' => null]);
        }
        return DB::transaction(function () use ($request) {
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
                    'created_by',
                    'course_type'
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
    }

    /**
     * @param $request
     * @param Course $course
     * @return void
     * @throws Throwable
     */
    public function updateCourse($request, Course $course): void
    {
        if (auth()->user()) {
            $request->request->add(['updated_by' => auth()->user()->id]);
        } else {
            $request->request->add(['updated_by' => null]);
        }
        DB::transaction(function () use ($course, $request) {
            $course->update(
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
            if (
                $request->has('evaluators') &&
                $request->has('remove_evaluators') === false
            ) {
                $this->courseEvaluatorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
                foreach ($request->evaluators as $evaluator) {
                    $this->courseEvaluatorMappingRepo->create([
                        'course_id' => $course->id,
                        'evaluator_id' => $evaluator
                    ]);
                }
            }
            if ($request->has('remove_evaluators')) {
                $this->courseEvaluatorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
            }
            if (
                $request->has('mentors') &&
                $request->has('remove_mentors') === false
            ) {
                $this->courseMentorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
                foreach ($request->mentors as $mentor) {
                    $this->courseMentorMappingRepo->create([
                        'course_id' => $course->id,
                        'mentor_id' => $mentor
                    ]);
                }
            }
            if ($request->has('remove_mentors')) {
                $this->courseMentorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
            }
        });
    }

    /**
     * @param Course $course
     * @return JsonResponse
     */
    public function courseMentors(Course $course): JsonResponse
    {
        return apiResponse([
            'mentors' => CourseMentorsMappingResource::collection(
                $course->mentors
            )
        ]);
    }

    public function courseStudentAssignmentsDashboardData(): JsonResponse
    {
        return apiResponse([
            'pie' => [
                ['Section', 'Number'],
                [
                    'Pending',
                    $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsPending()
                ],
                [
                    'Submitted',
                    $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsSubmittedAndEvaluated()
                ]
            ],
            'courses' => $this->courseRepo->topCoursesWithAssignmentPending()
        ]);
    }

    /**
     * @param Course $course
     * @return JsonResponse
     */
    public function batchesPerformance(Course $course): JsonResponse
    {
        $batchIds = $course
            ->enrollments()
            ->pluck('batch_id')
            ->unique();
        return $this->apiResponse([
            'batches_performance' => CourseBatchesResource::collection(
                CourseBatch::query()
                    ->with(['student_assignments', 'enrollments'])
                    ->whereIn('id', $batchIds)
                    ->get(['id', 'batch_date'])
            )
        ]);
    }
}
