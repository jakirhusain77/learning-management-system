<?php

namespace Modules\Notification\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Notification\Entities\Notification;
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
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery($relations)->paginate($count, $columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $data
     * @return LengthAwarePaginator
     */
    public function allWithSearchStudent(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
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
                fn(Builder $builder) => $builder->where(function ($query){
                    $query
                        ->Where(
                            'id',
                            request('student_id')
                        );
                })
            )
            ->when(
                !is_null(request('course_id')) &&
                    $this->checkCourseIds(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn('course_id', request('course_id'));
                    }
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', '=', request('search'))
                        ->orWhere(
                            'reg_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->latest();
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkCourseIds($data): bool
    {
        $validated = Validator::make(
            ['course_id' => $data],
            [
                'course_id' => ['array'],
                'course_id.*' => ['required_with:ids', 'exists:courses,id']
            ]
        )->validate();

        return true;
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

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->Where(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->OrWhereRelation(
                            'category',
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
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
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment', 
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereRelation(
                                        'batch',
                                        'id',
                                        '=',
                                        request('batch_id')
                                    );
                                });
                            }
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment', 
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereRelation(
                                        'package',
                                        'id',
                                        '=',
                                        request('package_id')
                                    );
                                });
                            }
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment', 
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereRelation(
                                        'course',
                                        'id',
                                        '=',
                                        request('course_id')
                                    );
                                });
                            }
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    date(
                        'Y-m-d',
                        strtotime(
                            '-' . request('historical_date_range') . ' day'
                        )
                    ) . ' 23:59:59'
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d')." 23:59:59"
                ])
            )
            ->with($relations)
            ->latest();
    }

    /**
     * @return Collection
     */
    public function resultsForZipDownload(): Collection
    {
        // if (
        //     !is_null(request('submitted_date_from')) &&
        //     !is_null(request('submitted_date_to'))
        // ) {
        //     $data = $this->checkSubmittedDatesForZip([
        //         'submitted_date_from' => request('submitted_date_from'),
        //         'submitted_date_to' => request('submitted_date_to')
        //     ]);
        //     return $this->model
        //         ::query()
        //         ->whereBetween('submitted_date', [
        //             'submitted_date_from' => $data['submitted_date_from'],
        //             'submitted_date_to' => $data['submitted_date_to']
        //         ])
        //         ->get();
        // }
        return Student
            ::query()
            ->get();
    }

}
