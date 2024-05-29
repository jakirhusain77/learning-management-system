<?php

namespace Modules\StudentAssignment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;

class StudentAssignmentRepository extends BaseRepository implements
    StudentAssignmentRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param StudentAssignment $model
     */
    public function __construct(StudentAssignment $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations)
            ->select($columns)
            ->cursorPaginate($count, $columns);
    }

    protected function searchQuery($relations)
    {
        $query = $this->model
            ->query()
            ->with($relations)
            ->latest('id');

        if (request('course_batch_id')) {
            $query->whereHas('enrollment', function (Builder $query) {
                $query->whereIn('batch_id', request('course_batch_id'));
            });
        }

        if (request('course_id')) {
            $query->whereHas('enrollment', function (Builder $query) {
                $query->whereHas('course', function (Builder $query) {
                    $query->whereIn('id', request('course_id'));
                });
            });
        }

        if (request('topic_id')) {
            $query->whereHas('assignment', function (Builder $query) {
                $query->whereHas('topic', function (Builder $query) {
                    $query->whereIn('id', request('topic_id'));
                });
            });
        }

        if (request('date_from') && request('date_from') !== '') {
            $dateFrom = Carbon::make(request('date_from'));
            if (request('date_to') && request('date_to') !== '') {
                $dateTo = Carbon::make(request('date_to'));
                $query->whereBetween('created_at', [$dateFrom, $dateTo->addDays()]);
            } else {
                $query->where('created_at', '>', $dateFrom);
            }
        }

        if (request('date_to') && request('date_to') !== '' && !request('date_from')) {
            $query->where('created_at', '<', Carbon::make(request('date_to'))->addDays());
        }

        if (request('status') && request('status') !== '') {
            if (request('status') == 2) {
                $query->whereNotIn('status', [5, 3])
                    ->where('submission_last_date', '>', date('Y-m-d'));
            } elseif (request('status') == 6) {
                $query->where('submission_last_date', '<', date('Y-m-d'))
                    ->where('submit_counter', 4);
            } else {
                $query->where('status', request('status'));
            }
        }

        if (request('search') && request('search') !== '') {
            $query->where(function (Builder $query) {
                $query->where('id', request('search'))
                    ->orWhere(function (Builder $query) {
                        $query->whereHas('enrollment', function (Builder $query) {
                            $query->where('enrollment_code', 'LIKE', '%' . request('search') . '%');
                        });
                    })
                    ->orWhere(function (Builder $query) {
                        $query->whereHas('enrollment.student', function (Builder $query) {
                            $query->where('full_name', 'LIKE', '%' . request('search') . '%');
                        });
                    })
                    ->orWhere(function (Builder $query) {
                        $query->whereHas('assignment.topic', function (Builder $query) {
                            $query->where('title', 'LIKE', '%' . request('search') . '%');
                        });
                    });
            });
        }

        return $query;
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotalCount(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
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
     * @param $enrollment_id
     * @param $topic_id
     * @return int
     */
    public function checkEnrollmentTopic($enrollment_id, $topic_id): int
    {
        return $this->model
            ::query()
            ->where('enrollment_id', $enrollment_id)
            ->whereHas('assignment', function (Builder $query) use ($topic_id) {
                $query->whereHas('topic', function (Builder $query) use (
                    $topic_id
                ) {
                    $query->where('id', $topic_id);
                });
            })
            ->count();
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param array $ids
     * @return int
     */
    public function deleteMultipleWhereStatusIsNotSubmitted(array $ids): int
    {
        return $this->model
            ::query()
            ->where('status', '!=', StudentAssignment::STATUS_SUBMITTED)
            ->where('status', '!=', StudentAssignment::STATUS_EVALUATED)
            ->whereIn('id', $ids)
            ->delete();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchSubmittedCount(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where(
                fn($builder) => $builder
                    ->where('status', StudentAssignment::STATUS_SUBMITTED)
                    ->orWhere('status', StudentAssignment::STATUS_EVALUATED)
            )
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchOnlySubmittedCount(
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)
            ->where(
                fn($builder) => $builder->whereIn('status', [
                    StudentAssignment::STATUS_SUBMITTED,
                    StudentAssignment::STATUS_EVALUATED,
                    StudentAssignment::STATUS_RESUBMITTED
                ])
            )
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchCreatedCount(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '!=', StudentAssignment::STATUS_DEACTIVE)
            ->count();
    }

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDays(int $days): int
    {
        return $this->model
            ::query()
            ->whereBetween('created_at', [
                today()->subDays($days),
                today()->addDays(1)
            ])
            ->count(['id']);
    }

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDaysWhereStatusIsBacklog(
        int $days
    ): int {
        return $this->model
            ::query()
            ->whereDate('submission_last_date', '<', today()->addDays(7))
            ->whereBetween('created_at', [
                today()->subDays($days),
                today()->addDays(1)
            ])
            ->count();
    }

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDaysWhereStatusIsPending(
        int $days
    ): int {
        return $this->model
            ::query()
            ->where('status', StudentAssignment::STATUS_ACTIVE)
            ->whereBetween('created_at', [
                today()->subDays($days),
                today()->addDays(1)
            ])
            ->count(['id']);
    }

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDaysWhereStatusIsSubmitted(
        int $days
    ): int {
        return $this->model
            ::query()
            ->where('status', StudentAssignment::STATUS_SUBMITTED)
            ->whereBetween('created_at', [
                today()->subDays($days),
                today()->addDays(1)
            ])
            ->count(['id']);
    }

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDaysWhereStatusIsEvaluated(
        int $days
    ): int {
        return $this->model
            ::query()
            ->where('status', StudentAssignment::STATUS_EVALUATED)
            ->whereBetween('created_at', [
                today()->subDays($days),
                today()->addDays(1)
            ])
            ->count(['id']);
    }

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsPending(): int
    {
        return $this->model
            ::query()
            ->where('status', StudentAssignment::STATUS_ACTIVE)
            ->count(['id']);
    }

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsSubmittedAndEvaluated(): int
    {
        return $this->model
            ::query()
            ->where('status', StudentAssignment::STATUS_SUBMITTED)
            ->count(['id']) +
            $this->model
                ::query()
                ->where('status', StudentAssignment::STATUS_EVALUATED)
                ->count(['id']);
    }

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsSubmitted(): int
    {
        return $this->model
            ::query()
            ->where('status', StudentAssignment::STATUS_SUBMITTED)
            ->count(['id']);
    }

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsEvaluated(): int
    {
        return $this->model
            ::query()
            ->where('status', StudentAssignment::STATUS_EVALUATED)
            ->count(['id']);
    }

    /**
     * @return int
     */
    public function totalStudentAssignments(): int
    {
        return $this->model::all()->count();
    }

    private function checkCourseBatchIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:course_batches,id']],
            [
                'ids.array' => 'Course batches id should be an array',
                'ids.*.exists' => 'Id should exist in the course batches'
            ]
        )->validate();

        return true;
    }

    private function checkCourseIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:courses,id']],
            [
                'ids.array' => 'Course id should be an array',
                'ids.*.exists' => 'Id should exist in the courses'
            ]
        )->validate();

        return true;
    }

    private function checkTopicIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:topics,id']],
            [
                'ids.array' => 'Topics id should be an array',
                'ids.*.exists' => 'Id should exist in the topics'
            ]
        )->validate();

        return true;
    }
}
