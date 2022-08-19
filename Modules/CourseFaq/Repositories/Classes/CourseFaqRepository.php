<?php

namespace Modules\CourseFaq\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\CourseFaq\Repositories\Interfaces\CourseFaqRepositoryInterface;

class CourseFaqRepository extends BaseRepository implements
    CourseFaqRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseFaq $model
     */
    public function __construct(CourseFaq $model)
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
        return $this->searchQuery($relations)->paginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'question',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'answer',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->latest();
    }

    /**
     * @param array $columns
     * @param int $count
     * @param int $courseId
     * @return CursorPaginator
     */
    public function searchSpecificCourseFaqs(
        int $courseId,
        array $columns = ['*'],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryForSpecificCourse($courseId)->cursorPaginate(
            $count,
            $columns
        );
    }

    /**
     * @param int $courseId
     * @return mixed
     */
    public function searchSpecificCourseFaqsTotal(int $courseId): mixed
    {
        return $this->searchQueryForSpecificCourse($courseId)->count();
    }

    private function searchQueryForSpecificCourse($courseId)
    {
        return $this->model
            ::query()
            ->where('course_id', $courseId)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'question',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'answer',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->latest('id');
    }
}
