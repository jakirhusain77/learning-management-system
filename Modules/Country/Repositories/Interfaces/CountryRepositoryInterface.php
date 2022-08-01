<?php

namespace Modules\Country\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface CountryRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCountries(
        array $columns = ['id', 'short', 'common_name', 'name']
    ): Collection;

     /**
     * @return Collection
     */
    public function getAllCountry(): Collection;

    /**
     * @param array $columns
     * @return int
     */
    public function countryCount(
        array $columns = []
    ): int;

}
