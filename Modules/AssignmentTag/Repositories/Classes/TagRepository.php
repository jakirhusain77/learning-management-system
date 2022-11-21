<?php

namespace Modules\AssignmentTag\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;

class TagRepository extends BaseRepository implements TagRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Tag $model
     */
    public function __construct(Tag $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTags(array $columns = ['id', 'name']): Collection
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('type')) &&
                    request('type') === Tag::STUDENT_TAG,
                fn(Builder $builder) => $builder->where(
                    'type',
                    '=',
                    Tag::STUDENT_TAG
                )
            )
            ->when(
                !is_null(request('type')) && request('type') === Tag::USER_TAG,
                fn(Builder $builder) => $builder->where(
                    'type',
                    '=',
                    Tag::USER_TAG
                )
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === Tag::ASSIGNMENT_TAG,
                fn(Builder $builder) => $builder->where(
                    'type',
                    '=',
                    Tag::ASSIGNMENT_TAG
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->limit(10)
            ->get($columns);
    }
}
