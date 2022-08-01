<?php

namespace Modules\Country\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Country\Entities\Country;
use Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;

class CountryRepository extends BaseRepository implements
    CountryRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Country $model
     */
    public function __construct(Country $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCountries(
        array $columns = ['id', 'short', 'name', 'common_name', 'phone_code']
    ): Collection {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('short', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'common_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'common_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'phone_code',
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
     * @return int
     */
    public function countryCount(
        array $columns = []
    ): int {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('short', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'common_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'common_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'phone_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->count();
    }

    /**
     * @return Collection
     */
    public function getAllCountry(): Collection
    {
        return $this->model->all();
    }
}
