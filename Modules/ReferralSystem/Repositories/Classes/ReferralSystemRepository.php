<?php
namespace Modules\ReferralSystem\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\ReferralSystem\Repositories\Interfaces\ReferralSystemInterfaceRepository;
use Modules\Student\Entities\Student;
use Illuminate\Contracts\Pagination\CursorPaginator;
class ReferralSystemRepository extends BaseRepository implements ReferralSystemInterfaceRepository
{

     /**
     * ReferralSystem constructor.
     *
     * @param Student $model
     */
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

     /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
       public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations)
            ->select($columns)
            ->cursorPaginate($count, $columns);
    }

     protected function searchQuery($relations)
    {
            return $this->model
                ::query()
                ->with($relations)
                ->latest('id');
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotalCount(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }
    
}
?>