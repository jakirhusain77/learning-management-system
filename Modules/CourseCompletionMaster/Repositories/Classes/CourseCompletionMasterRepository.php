<?php

namespace Modules\CourseCompletionMaster\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Assignment\Entities\Assignment;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassParticipants;
use Modules\Course\Entities\Course;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;

class CourseCompletionMasterRepository extends BaseRepository implements
    CourseCompletionMasterRepositoryInterface
{
    /**
     * Assignment Repository constructor.
     *
     * @param Enrollment $enrollment
     * @param Result $result
     * @param ClassParticipants $classParticipants
     * @param ResultExerciseScore $resultExerciseScore
     */
    public function __construct(
        Enrollment $enrollment,
        Result $result,
        ResultExerciseScore $resultExerciseScore,
        ClassParticipants $classParticipants
    ) {
        $this->enrollment = $enrollment;
        $this->result = $result;
        $this->classParticipants = $classParticipants;
        $this->resultExerciseScore = $resultExerciseScore;
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->enrollment
            ::query()
            ->where('status', Enrollment::ACTIVE)
            ->whereNotNull('batch_id')
            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('enrollment_code')),
                fn(Builder $builder) => $builder->whereIn(
                    'enrollment_code',
                    request('enrollment_code')
                )
            )
            ->when(
                !is_null(request('course_category')),
                fn(Builder $builder) => $builder->whereHas('course', function (
                    Builder $builder
                ) {
                    $builder->whereIn(
                        'course_category_id',
                        request('course_category')
                    );
                })
            )
            ->when(
                !is_null(request('max_percent')) &&
                    !is_null(request('min_percent')),
                fn(Builder $builder) => $builder->whereBetween(
                    'current_percent',
                    [request('min_percent'), request('max_percent')]
                )
            )
            ->when(
                !is_null(request('start_date')) &&
                    !is_null(request('end_date')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    request('start_date') . ' 00:00:00',
                    request('end_date') . ' 23:59:59'
                ])
            )
            ->when(
                !is_null(request('course_expiry_start_date')) &&
                    !is_null(request('course_expiry_end_date')),
                fn(Builder $builder) => $builder->whereBetween(
                    'course_expiry_date',
                    [
                        request('course_expiry_start_date') . ' 00:00:00',
                        request('course_expiry_end_date') . ' 23:59:59'
                    ]
                )
            )
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'student_id',
                    request('student_id')
                )
            )
            ->when(
                !is_null(request('completed_passing_criteria')) &&
                    request('completed_passing_criteria') === 'completed',
                fn(Builder $builder) => $builder->where(
                    'completed',
                    Enrollment::COMPLETED
                )
            )
            ->when(
                !is_null(request('completed_passing_criteria')) &&
                    request('completed_passing_criteria') === 'not_completed',
                fn(Builder $builder) => $builder->where(
                    'completed',
                    Enrollment::NOT_COMPLETED
                )
            )
            ->when(
                !is_null(request('check_lms_mcq')) &&
                    request('check_lms_mcq') === 'completed',
                fn(Builder $builder) => $builder
                    ->where('passing_criteria', 'LIKE', '%"lms_mcq":"Y"%')
                    ->orWhere('passing_criteria', 'LIKE', '%"lms_mcq":"1"%')
                    ->where('mcq_completed', Enrollment::MCQ_COMPLETED)
            )
            ->when(
                !is_null(request('check_lms_mcq')) &&
                    request('check_lms_mcq') === 'not_completed',
                fn(Builder $builder) => $builder
                    ->where('passing_criteria', 'LIKE', '%"lms_mcq":"N"%')
                    ->orWhere('passing_criteria', 'LIKE', '%"lms_mcq":"1"%')
                    ->where('mcq_completed', Enrollment::MCQ_NOT_COMPLETED)
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'enrollment_code',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithoutPaginationWithSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param $bootcamp_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getBootcampWrittenCount(
        $bootcamp_id,
        $enrollment_id,
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed {
        return $this->resultExerciseScore
            ::query()
            ->whereRelation('result', 'student_id', '=', $student_id)
            ->whereRelation('result', 'latest', Result::ACTIVE)
            ->whereRelation('result', 'is_review_done', 1)
            ->whereHas('result', function ($query) use ($bootcamp_id) {
                $query->whereHas('student_assignment', function ($query) use (
                    $bootcamp_id
                ) {
                    $query->whereHas('enrollment', function ($query) use (
                        $bootcamp_id
                    ) {
                        $query->where('bootcamp_id', $bootcamp_id);
                    });
                });
            })
            ->whereHas('result', function ($query) use ($enrollment_id) {
                $query->whereHas('student_assignment', function ($query) use (
                    $enrollment_id
                ) {
                    $query->whereHas('enrollment', function ($query) use (
                        $enrollment_id
                    ) {
                        $query->where('enrollment_id', $enrollment_id);
                    });
                });
            })
            ->whereHas('result', function ($query) use ($enrollment_id) {
                $query->whereHas('student_assignment', function ($query) {
                    $query->whereHas('enrollment', function ($query) {
                        $query->whereHas('course', function ($query) {
                            $query->where(
                                'course_type',
                                Course::BOOTCAMP_COURSE
                            );
                        });
                    });
                });
            })
            ->count();
    }

    /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getEnrollmentWrittenCount(
        $enrollment_id,
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed {
        return $this->resultExerciseScore
            ::query()
            ->whereRelation('result', 'student_id', $student_id)
            ->whereRelation('result', 'latest', Result::ACTIVE)
            ->whereRelation('result', 'is_review_done', 1)
            ->whereHas('result', function ($query) {
                $query->whereHas('student_assignment', function ($query) {
                    $query->whereHas('assignment', function ($query) {
                        $query->where(
                            'assignment_type',
                            Assignment::TYPE_WRITTEN
                        );
                    });
                });
            })
            ->whereHas('result', function ($query) use ($enrollment_id) {
                $query->whereHas('student_assignment', function ($query) use (
                    $enrollment_id
                ) {
                    $query->whereHas('enrollment', function ($query) use (
                        $enrollment_id
                    ) {
                        $query->where('enrollment_id', $enrollment_id);
                    });
                });
            })
            ->count();
    }

    /**
     * @param $enrollment_id
     * @param $student_id
     * @return int
     */
    public function getEnrollmentSubjectiveCount(
        $enrollment_id,
        $student_id
    ): int {
        return $this->resultExerciseScore
            ::query()
            ->where(function ($builder) use ($enrollment_id, $student_id) {
                $builder
                    ->whereRelation('result', 'student_id', $student_id)
                    ->whereRelation('result', 'latest', Result::ACTIVE)
                    ->whereRelation('result', 'is_review_done', 1)
                    ->whereHas('result', function ($query) {
                        $query->whereHas('student_assignment', function (
                            $query
                        ) {
                            $query->whereHas('assignment', function ($query) {
                                $query->where(
                                    'assignment_type',
                                    Assignment::TYPE_SUBJECTIVE
                                );
                            });
                        });
                    })
                    ->whereHas('result', function ($query) use (
                        $enrollment_id
                    ) {
                        $query->whereHas('student_assignment', function (
                            $query
                        ) use ($enrollment_id) {
                            $query->whereHas('enrollment', function (
                                $query
                            ) use ($enrollment_id) {
                                $query->where('enrollment_id', $enrollment_id);
                            });
                        });
                    })
                    ->whereNotNull('obtain_marks');
            })
            ->count();
    }

    /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getSubjectiveResults(
        array $assignment_ids,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->resultExerciseScore
            ::query()
            ->select('obtain_marks')
            ->whereRelation('result', 'is_review_done', 1)
            ->whereRelation('result', 'latest', Result::ACTIVE)
            ->whereHas('result', function ($query) {
                $query->whereHas('student_assignment', function ($query) {
                    $query->whereHas('assignment', function ($query) {
                        $query->where(
                            'assignment_type',
                            Assignment::TYPE_SUBJECTIVE
                        );
                    });
                });
            })
            ->whereHas('result', function ($query) use ($assignment_ids) {
                $query->whereHas('student_assignment', function ($query) use (
                    $assignment_ids
                ) {
                    $query->whereIn('id', $assignment_ids);
                });
            })
            ->orderBy('result_id', 'desc')
            ->orderBy('serial_number')
            ->get();
    }

    /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getWrittenResults(
        array $assignment_ids,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->resultExerciseScore
            ::query()
            ->select('obtain_marks')
            ->whereRelation('result', 'is_review_done', 1)
            ->whereRelation('result', 'latest', Result::ACTIVE)
            ->whereHas('result', function ($query) {
                $query->whereHas('student_assignment', function ($query) {
                    $query->whereHas('assignment', function ($query) {
                        $query->where(
                            'assignment_type',
                            Assignment::TYPE_WRITTEN
                        );
                    });
                });
            })
            ->whereHas('result', function ($query) use ($assignment_ids) {
                $query->whereHas('student_assignment', function ($query) use (
                    $assignment_ids
                ) {
                    $query->whereIn('id', $assignment_ids);
                });
            })
            ->orderBy('result_id')
            ->orderBy('serial_number')
            ->get();
    }

    /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getBootcampWrittenResults(
        array $assignment_ids,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->resultExerciseScore
            ::query()
            ->select('obtain_marks')
            ->whereRelation('result', 'is_review_done', 1)
            ->whereRelation('result', 'latest', Result::ACTIVE)
            ->whereHas('result', function ($query) {
                $query->whereHas('student_assignment', function ($query) {
                    $query->whereHas('assignment', function ($query) {
                        $query
                            ->where('assignment_type', Assignment::TYPE_WRITTEN)
                            ->where('is_bootcamp_written', 1);
                    });
                });
            })
            ->whereHas('result', function ($query) use ($assignment_ids) {
                $query->whereHas('student_assignment', function ($query) use (
                    $assignment_ids
                ) {
                    $query->whereIn('id', $assignment_ids);
                });
            })
            ->orderBy('result_id')
            ->orderBy('serial_number')
            ->get();
    }

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalClassDetails(
        $student_id,
        $course_id,
        $batch_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->classParticipants
            ::query()
            ->where('student_id', $student_id)
            ->where('is_attended', '!=', 'P')
            ->whereRelation('classes', 'status', Classes::ONN)
            ->whereRelation(
                'classes',
                fn(Builder $builder) => $builder->whereRelation(
                    'classCourse',
                    'course_id',
                    $course_id
                )
            )
            ->whereRelation(
                'classes',
                fn(Builder $builder) => $builder->whereRelation(
                    'classCourse',
                    fn(Builder $builder) => $builder->whereRelation(
                        'classCourseBatch',
                        'batch_id',
                        $batch_id
                    )
                )
            )
            ->count();
    }

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getAttendedClassDetails(
        $student_id,
        $course_id,
        $batch_id,
        array $relations = []
    ): mixed {
        return $this->classParticipants
            ::query()
            ->where('student_id', $student_id)
            ->where('is_attended', 'Y')
            ->whereRelation('classes', 'status', Classes::ONN)
            ->whereRelation(
                'classes',
                fn(Builder $builder) => $builder->whereRelation(
                    'classCourse',
                    'course_id',
                    $course_id
                )
            )
            ->whereRelation(
                'classes',
                fn(Builder $builder) => $builder->whereRelation(
                    'classCourse',
                    fn(Builder $builder) => $builder->whereRelation(
                        'classCourseBatch',
                        'batch_id',
                        $batch_id
                    )
                )
            )
            ->count();
    }

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getAbsentClassDetails(
        $student_id,
        $course_id,
        $batch_id,
        array $relations = []
    ): mixed {
        return $this->classParticipants
            ::query()
            ->where('student_id', $student_id)
            ->where('is_attended', 'N')
            ->whereRelation('classes', 'status', Classes::ONN)
            ->whereRelation(
                'classes',
                fn(Builder $builder) => $builder->whereRelation(
                    'classCourse',
                    'course_id',
                    $course_id
                )
            )
            ->whereRelation(
                'classes',
                fn(Builder $builder) => $builder->whereRelation(
                    'classCourse',
                    fn(Builder $builder) => $builder->whereRelation(
                        'classCourseBatch',
                        'batch_id',
                        $batch_id
                    )
                )
            )
            ->count();
    }
}
