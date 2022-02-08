<?php

namespace Modules\Topic\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Topic\Entities\Topic;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;

class TopicRepository extends BaseRepository implements TopicRepositoryInterface
{
    /**
     * TopicRepository constructor.
     *
     * @param Topic $model
     */
    public function __construct(Topic $model)
    {
        parent::__construct($model);
    }
}
