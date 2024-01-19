<?php 
namespace Modules\ReferralSystem\Repositories\Interfaces;
use Illuminate\Contracts\Pagination\CursorPaginator; 

interface ReferralSystemInterfaceRepository
{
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
    ): CursorPaginator;

      /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotalCount(array $relations = []): mixed;

}
?>