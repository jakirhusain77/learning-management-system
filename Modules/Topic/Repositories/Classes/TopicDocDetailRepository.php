<?php

namespace Modules\Topic\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Topic\Entities\TopicDocDetail;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;

class TopicDocDetailRepository extends BaseRepository implements
    TopicDocDetailRepositoryInterface
{
    /**
     * TopicRepository constructor.
     *
     * @param TopicDocDetail $model
     */
    public function __construct(TopicDocDetail $model)
    {
        parent::__construct($model);
    }
}
