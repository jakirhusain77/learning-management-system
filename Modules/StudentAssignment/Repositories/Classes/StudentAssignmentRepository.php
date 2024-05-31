<?php

namespace Modules\StudentAssignment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Entities\StudentAssignmentView;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;

class StudentAssignmentRepository extends BaseRepository implements
    StudentAssignmentRepositoryInterface
{
    // private StudentAssignmentView $studentAssignmentView;
    /**
     * UserRepository constructor.
     *
     * @param StudentAssignment $model
     */
    public function __construct(
        StudentAssignmentView $model,
        // StudentAssignmentView $studentAssignmentView
    ) {
        parent::__construct($model);
        // $this->studentAssignmentView = $studentAssignmentView;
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
        $allParams = request()->all();
        if (
            (count($allParams) == 1 && array_key_exists('rows', $allParams)) ||
            (count($allParams) == 2  && array_key_exists('rows', $allParams) && array_key_exists('cursor', $allParams))
            || (count($allParams) === 0)
        ) {
            return StudentAssignment::query()->with($relations)->latest('id');
        } else {
            return $this->model
                ::query()
                ->searchAndFilters(request()->all())
                ->with($relations)
                ->latest('student_assignments_view.id');
        }
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotalCount(array $relations = []): mixed
    {
        $allParams = request()->all();
        if (
            (count($allParams) === 1 && array_key_exists('rows', $allParams)) ||
            (count($allParams) === 2  && array_key_exists('rows', $allParams) && array_key_exists('cursor', $allParams))
        ) {
            $data =  StudentAssignment::query()->selectRaw('count(id) as total')->first();
            return $data->total;
        } else {
            return $this->searchQuery($relations)->count();
        }
        // if()
        // $count = StudentAssignment::selectRaw('count(*) as total')->first();
        // return $count->total;
        // // return $this->searchQuery($relations)->count();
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
        $allParams = request()->all();
        if (
            (count($allParams) == 1 && array_key_exists('rows', $allParams)) ||
            (count($allParams) == 2  && array_key_exists('rows', $allParams) && array_key_exists('cursor', $allParams))
            || (count($allParams) === 0)
        ) {
            return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
        } else {
            return $this->searchQuery($relations)
            ->where('student_assignments_view.id', '<=', $id)
            ->count($columns);
        }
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
        $allParams = request()->all();
        if (
            (count($allParams) == 1 && array_key_exists('rows', $allParams)) ||
            (count($allParams) == 2  && array_key_exists('rows', $allParams) && array_key_exists('cursor', $allParams))
            || (count($allParams) === 0)
        ) {
            return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
        } else {
            return $this->searchQuery($relations)
            ->where('student_assignments_view.id', '<=', $id)
            ->count($columns);
        }
        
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
                fn ($builder) => $builder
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

        $allParams = request()->all();
        if (
            (count($allParams) === 1 && array_key_exists('rows', $allParams)) ||
            (count($allParams) === 2  && array_key_exists('rows', $allParams) && array_key_exists('cursor', $allParams))
            || (count($allParams) === 0)
        ) {
            $data =  StudentAssignment::query()
                ->whereIn('status', [
                    StudentAssignment::STATUS_SUBMITTED,
                    StudentAssignment::STATUS_EVALUATED,
                    StudentAssignment::STATUS_RESUBMITTED
                ])
                ->selectRaw('count(*) as total')->first();

            return $data->total;
        } else {
            return $this->searchQuery($relations)
                ->where(
                    fn ($builder) => $builder->whereIn('student_assignments_view.status', [
                        StudentAssignment::STATUS_SUBMITTED,
                        StudentAssignment::STATUS_EVALUATED,
                        StudentAssignment::STATUS_RESUBMITTED
                    ])
                )
                ->count();
        }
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
