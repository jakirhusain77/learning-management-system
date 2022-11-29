<?php

namespace Modules\BookDeliveryLog\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\BookDeliveryLog\Repositories\Interfaces\BookDeliveryLogRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;

class BookDeliveryLogRepository extends BaseRepository implements
BookDeliveryLogRepositoryInterface
{
    /**
     * BookDeliveryLog Repository constructor.
     *
     * @param BookDeliveryLog $model
     */
    public function __construct(BookDeliveryLog $model)
    {
        parent::__construct($model);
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
        int   $count = 15
    ): CursorPaginator
    {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('bootcamp_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'bootcamp_id',
                    request('bootcamp_id')
                )
            )
            ->when(
                !is_null(request('created_date_from')) && !is_null(request('created_date_to')),
                fn(Builder $builder) => $builder->whereBetween(
                    'created_at', [
                        request('created_date_from'),
                        request('created_date_to')
                    ]
                )
            )
            ->when(
                !is_null(request('send_date_from')) && !is_null(request('send_date_to')),
                fn(Builder $builder) => $builder->whereBetween(
                    'sent_on', [
                        request('send_date_from'),
                        request('send_date_to')
                    ]
                )
            )
            ->when(
                !is_null(request('is_sent')),
                fn(Builder $builder) => $builder->where(
                    'is_sent',
                    request('is_sent')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function($query){
                    $query
                        ->where(
                            'student_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'student_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'phone_number',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'student_email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'course_or_bootcamp_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'sku',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'book_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'address',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'city',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'state',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'city',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'pin_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithTotalSearch(array $relations = []): mixed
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
    ): int
    {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }
}
