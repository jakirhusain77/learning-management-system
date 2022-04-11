<?php

namespace Modules\Topic\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface TopicDocDetailRepositoryInterface
{
    /**
     * @param array $columns
     * @param int $topicId
     * @return Collection
     */
    public function allWithSpecificTopicWithOutPagination(
        int $topicId,
        array $columns = ['*']
    ): Collection;

    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithId($id): mixed;
}
