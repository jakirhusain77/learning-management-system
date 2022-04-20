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
            ->when(
                !is_null(request('count')),
                fn(Builder $builder) => $builder->limit(request('count'))
            )
            ->get($columns);
    }

    /**
     * @return Collection
     */
    public function getAllCountry(): Collection
    {
        return $this->model->all();
    }
}
