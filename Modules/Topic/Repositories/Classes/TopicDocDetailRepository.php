<?php

namespace Modules\Topic\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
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

    /**
     * @param array $columns
     * @param int $topicId
     * @return Collection
     */
    public function allWithSpecificTopicWithOutPagination(
        int $topicId,
        array $columns = ['*']
    ): Collection {
        return $this->model
            ::query()
            ->where('topic_id', $topicId)
            ->get($columns);
    }

    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithId($id): mixed
    {
        return $this->model
            ::query()
            ->where('topic_id', $id)
            ->delete();
    }
}
