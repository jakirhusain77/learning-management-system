<?php

namespace Modules\StudentNotifications\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface StudentNotificationsRepositoryInterface
{
    /**
     * @param $student_id
     * @param $assignment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function markSingleAsRead(
        $student_id,
        $notification_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $student_id
     * @param $assignment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function markAllAsRead(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;


    /**
     * @param $notification_id
     * @param $parent_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getAllComments(
        $notification_id,
        $parent_id = null,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    

}
