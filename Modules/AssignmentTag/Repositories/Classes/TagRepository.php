<?php

namespace Modules\AssignmentTag\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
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
}
