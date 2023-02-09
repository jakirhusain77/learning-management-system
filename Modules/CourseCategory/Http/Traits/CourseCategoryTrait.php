<?php

namespace Modules\CourseCategory\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategory\Http\Controllers\CourseCategoryController;
use Modules\StudentAssignment\Entities\StudentAssignment;

trait CourseCategoryTrait
{
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->courseCategoryRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->courseCategoryRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->courseCategoryRepo->allWithSearchCountWithPreviousPageCursor(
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
     * @param CourseCategory $category
     * @param $totalRecordsCount
     * @param $rows
     * @return array
     */
    public function calculateCoursePerformanceRangeForCursor(
        CourseCategory $category,
                       $totalRecordsCount,
                       $rows
    ): array
    {
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->searchAndFilterQueryForCoursePerformance(
                    $category
                )
                    ->where('id', '>=', $cursor->id)
                    ->count();
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->searchAndFilterQueryForCoursePerformance(
                $category
            )
                ->where('id', '<=', $cursor->id)
                ->count();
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
     * @param CourseCategory $category
     * @return HasMany|mixed
     */
    protected function searchAndFilterQueryForCoursePerformance(
        CourseCategory $category
    ): mixed
    {
        return $category
            ->courses()
            ->select(['id', 'course_name'])
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(
                    'course_name',
                    'LIKE',
                    '%' . request('search') . '%'
                )
            )
            ->with([
                'enrollments' => function ($query) {
                    $query
                        ->select(['package_id', 'batch_id', 'course_id'])
                        ->withCount([
                            'studentAssignments',
                            'studentAssignments as submitted_assignments_count' => function (
                                $query
                            ) {
                                $query
                                    ->where(
                                        'student_assignments.status',
                                        '=',
                                        StudentAssignment::STATUS_SUBMITTED
                                    )
                                    ->orWhere(
                                        'student_assignments.status',
                                        '=',
                                        StudentAssignment::STATUS_EVALUATED
                                    );
                            },
                            'studentAssignments as un_submitted_assignments_count' => function (
                                $query
                            ) {
                                $query->where(
                                    'student_assignments.status',
                                    '=',
                                    StudentAssignment::STATUS_ACTIVE
                                );
                            }
                        ]);
                }
            ])
            ->withCount([
                'enrollments',
                'student_assignments',
                'student_assignments as submitted_student_assignments' => function (
                    Builder $query
                ) {
                    $query
                        ->where(
                            'student_assignments.status',
                            '=',
                            StudentAssignment::STATUS_SUBMITTED
                        )
                        ->orWhere(
                            'student_assignments.status',
                            '=',
                            StudentAssignment::STATUS_EVALUATED
                        );
                },
                'enrollments as number_of_students_submitted_assignments' => function (
                    Builder $query
                ) {
                    $query
                        ->whereRelation(
                            'studentAssignments',
                            'status',
                            '=',
                            StudentAssignment::STATUS_SUBMITTED
                        )
                        ->orWhereRelation(
                            'studentAssignments',
                            'status',
                            '=',
                            StudentAssignment::STATUS_EVALUATED
                        );
                },
                'enrollments as number_of_students_who_have_student_assignments' => function (
                    Builder $query
                ) {
                    $query->whereHas('studentAssignments');
                }
            ])
            ->latest('id');
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function activity($id): mixed
    {
        if (!$this->courseCategoryRepo->findById($id)) {
            return apiResponse([], 'Course Category Not Found', 'error', 404);
        }
        return $this->logOfCourseCategory(
            ['id', 'description', 'causer_id', 'event', 'created_at'],
            $id
        );
    }
}
