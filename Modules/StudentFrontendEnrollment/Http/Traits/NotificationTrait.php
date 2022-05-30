<?php

namespace Modules\StudentFrontendEnrollment\Http\Traits;

use Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Throwable;
use DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Notification\Entities\Notification;

trait NotificationTrait
{
    private Notification $notificationModel;

    public function __construct(
        Notification $notificationModel
    )
    {
        $this->notificationModel = $notificationModel;
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return LengthAwarePaginator
     */
    public function getNotification(
        array $columns = ['*'],
        array $relations = [],
        $count = 24
    ) : LengthAwarePaginator{
        return $this->notificationModel::query()
                    ->latest()
                    ->paginate($count, $columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getLatestFive(
        array $columns = ['*'],
        array $relations = []
    ) : mixed{
        return $this->notificationModel::query()
                    ->limit(5)
                    ->orderBy('id', 'DESC')
                    ->get();
    }

}
