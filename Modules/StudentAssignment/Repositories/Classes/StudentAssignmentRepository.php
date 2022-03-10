<?php

namespace Modules\StudentAssignment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->model
            ->query()
            ->when(
                request('course_batch_id') && request('course_batch_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function ($query) {
                        $query->whereRelation(
                            'batch',
                            'id',
                            '=',
                            request('course_batch_id')
                        );
                    }
                )
            )
            ->when(
                request('topic_id') && request('topic_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'assignment',
                    function ($query) {
                        $query->whereRelation(
                            'topic',
                            'id',
                            '=',
                            request('topic_id')
                        );
                    }
                )
            )
            ->when(
                request('course_id') && request('course_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function ($query) {
                        $query->whereRelation(
                            'course',
                            'id',
                            '=',
                            request('course_id')
                        );
                    }
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))->addDays()
                )
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->whereRelation(
                        'enrollment',
                        'enrollment_code',
                        'LIKE',
                        request('search') . '%'
                    )
                    ->orWhereHas('enrollment', function ($query) {
                        $query->whereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
                    ->orWhereHas('enrollment', function ($query) {
                        $query->whereRelation(
                            'course',
                            'course_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
                    ->orWhereHas('assignment', function ($query) {
                        $query->whereRelation(
                            'topic',
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
            )
            ->with($relations)
            ->latest()
            ->paginate($count, $columns);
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
        return $this->model
            ->query()
            ->when(
                request('course_batch_id') && request('course_batch_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function ($query) {
                        $query->whereRelation(
                            'batch',
                            'id',
                            '=',
                            request('course_batch_id')
                        );
                    }
                )
            )
            ->when(
                request('topic_id') && request('topic_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'assignment',
                    function ($query) {
                        $query->whereRelation(
                            'topic',
                            'id',
                            '=',
                            request('topic_id')
                        );
                    }
                )
            )
            ->when(
                request('course_id') && request('course_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function ($query) {
                        $query->whereRelation(
                            'course',
                            'id',
                            '=',
                            request('course_id')
                        );
                    }
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        dump($dateFrom, $dateTo);
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))->addDays()
                )
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->whereRelation(
                        'enrollment',
                        'enrollment_code',
                        'LIKE',
                        request('search') . '%'
                    )
                    ->orWhereHas('enrollment', function ($query) {
                        $query->whereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
                    ->orWhereHas('enrollment', function ($query) {
                        $query->whereRelation(
                            'course',
                            'course_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
                    ->orWhereHas('assignment', function ($query) {
                        $query->whereRelation(
                            'topic',
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
            )
            ->with($relations)
            ->latest()
            ->get($columns);
    }
}
