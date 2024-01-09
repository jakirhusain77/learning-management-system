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


    
}
?>