<?php

namespace Modules\Notification\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Modules\Student\Entities\Student;
use Validator;

class NotificationRepository extends BaseRepository implements
    NotificationRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Notification $model
     */
    public function __construct(Notification $model)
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

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allStudentWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int   $count = 15
    ): LengthAwarePaginator
    {
        return $this->searchQueryStudent($relations)->paginate(
            $count,
            $columns
        );
    }

    private function searchQueryStudent($relations)
    {
        return Student
            ::query()
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->where(
                    'id',
                    request('student_id')
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder->whereRelation(
                        'course',
                        fn(Builder $builder) => $builder->where(
                            'id',
                            request('course_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder->whereRelation(
                        'batch',
                        fn(Builder $builder) => $builder->where(
                            'id',
                            request('batch_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder->whereRelation(
                        'package',
                        fn(Builder $builder) => $builder->where(
                            'id',
                            request('package_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where(function ($query) {
                        return $query
                            ->where('full_name', 'LIKE', '%' . request('search') . '%')
                            ->orWhere('email', request('search'))
                            ->orWhere('phone', request('search'))
                            ->orWhere('reg_code', request('search'))
                            ->get();
                    })
            )
            ->with($relations)
            ->latest();
    }

    // private function searchQueryStudent($relations)
    // {
    //     return $this->model
    //         ::query()
    //         ->when(
    //             !is_null(request('student_id')),
    //             fn(Builder $builder) => $builder->whereHas(
    //                 'user_notification', function($query){
    //                     $query->whereHas('student', function($query){
    //                         $query->Where(
    //                             'id',
    //                             '=',
    //                             request('student_id')
    //                         );
    //                     });
    //                 }
    //             )
    //         )
    //         ->when(
    //             !is_null(request('course_id')),
    //             fn(Builder $builder) => $builder->whereHas(
    //                 'course_notification',
    //                 function ($query) {
    //                     $query->where(
    //                         'course_id',
    //                         '=',
    //                         request('course_id')
    //                     );
    //                 }

    //             )
    //         )
    //         ->when(
    //             !is_null(request('package_id')),
    //             fn(Builder $builder) => $builder->whereHas(
    //                 'package_notification',
    //                 function ($query) {
    //                     $query->where(
    //                         'package_id',
    //                         '=',
    //                         request('package_id')
    //                     );
    //                 }

    //             )
    //         )
    //         ->when(
    //             !is_null(request('batch_id')),
    //             fn(Builder $builder) => $builder->whereHas(
    //                 'batch_notification',
    //                 function ($query) {
    //                     $query->where(
    //                         'batch_id',
    //                         '=',
    //                         request('batch_id')
    //                     );
    //                 }

    //             )
    //         )
    //         ->when(
    //             !is_null(request('search')),
    //             fn(Builder $builder) => $builder->whereHas(
    //                 'user_notification', function($query){
    //                     $query->whereHas('student', function($query){
    //                         $query->Where(
    //                             'full_name',
    //                             'LIKE',
    //                             '%' . request('search') . '%'
    //                         )
    //                         ->OrWhere(
    //                             'email',
    //                             'LIKE',
    //                             '%' . request('search') . '%'
    //                         )
    //                         ->OrWhere(
    //                             'phone',
    //                             'LIKE',
    //                             '%' . request('search') . '%'
    //                         )
    //                         ->OrWhere(
    //                             'reg_code',
    //                             'LIKE',
    //                             '%' . request('search') . '%'
    //                         );
    //                     });
    //                 }
    //             )
    //         )
    //         ->with($relations)
    //         ->latest();
    // }

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection
    {
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCategories(
        array $columns = ['id', 'title', 'colour']
    ): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return NotificationCategory::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'colour',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCategoriesCount(
        array $relations = []
    ): int
    {
        return NotificationCategory::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'colour',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTags(
        array $columns = ['id', 'title']
    ): Collection
    {
        return NotificationTags::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->limit(10)
            ->get($columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where(
                        'title',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhere(
                        'content',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhereRelation(
                        'category',
                        'title',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhereHas(
                        'course_notification',
                        fn(Builder $query) => $query->WhereRelation(
                            'courses',
                            'course_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                    )
                    ->orWhereHas(
                        'batch_notification',
                        fn(Builder $query) => $query->WhereRelation(
                            'batches',
                            'batch_date',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                    )
                    ->orWhereHas(
                        'channel',
                        fn(Builder $query) => $query->WhereRelation(
                            'notification_channel',
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                    )
            )
            ->when(
                !is_null(request('category_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'category',
                            'id',
                            '=',
                            request('category_id')
                        );
                })
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'batch_notification',
                    function ($query) {
                        $query->whereIn(
                            'batch_id',
                            request('batch_id')
                        );
                    }

                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'package_notification',
                    function ($query) {
                        $query->whereIn(
                            'package_id',
                            request('package_id')
                        );
                    }

                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'course_notification',
                    function (Builder $builder) {
                        $builder->whereIn('course_id', request('course_id'));
                    }
                // function ($query) {
                //     $query->whereIn(
                //         'course_id',
                //         // array(193,195)
                //         request('course_id')
                //     );
                // }

                )
            )
            ->when(
                !is_null(request('min_date')) && !is_null(request('max_date')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    request('min_date') . ' 00:00:00',
                    request('max_date') . ' 23:59:59'
                ])
            )
            ->when(
                !is_null(request('current_date_range')) && !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d') . " 23:59:59"
                ])
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_notification(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_pending_notification(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('sent_at', '=', NULL)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_sent_notification(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('sent_at', '!=', NULL)
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCategoriesWithArray(
        array $columns = ['id', 'title', 'colour']
    ): Collection
    {
        return NotificationCategory::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }

    public function comment_get(
        $notification_id,
        $parent_id = null,
        array $columns = ['*'],
        array $relations = []
    ): mixed
    {
        return NotificationComment::query()
            ->when(
                !is_null($parent_id),
                fn(Builder $builder) => $builder->where('parent_id', $parent_id)
            )
            ->when(
                is_null($parent_id),
                fn(Builder $builder) => $builder->where('parent_id', null)
            )
            ->where('notification_id', $notification_id)
            ->where('deleted_at', null)
            ->get();
    }

}
