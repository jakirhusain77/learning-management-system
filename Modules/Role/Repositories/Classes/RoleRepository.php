<?php

namespace Modules\Role\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Role\Repositories\Interfaces\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;

class RoleRepository extends BaseRepository implements RoleRepositoryInterface
{
    /**
     * RoleRepository constructor.
     *
     * @param Role $model
     */
    public function __construct(Role $model)
    {
        parent::__construct($model);
    }

    public function findByName($name)
    {
        return $this->model
            ->query()
            ->where('name', $name)
            ->get()
            ->first();
    }

    public function allWithSearch(
        $search,
        array $columns = ['*'],
        int $rows = 15
    ) {
        if ($search !== '') {
            return $this->model
                ->query()
                ->where('id', 'like', '%' . $search . '%')
                ->orwhere('name', 'like', '%' . $search . '%')
                ->latest()
                ->paginate($rows, $columns);
        }

        return $this->model
            ->query()
            ->latest()
            ->paginate($rows, $columns);
    }
}
