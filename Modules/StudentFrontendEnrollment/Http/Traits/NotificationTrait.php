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
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationTag;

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
        $data = $this->notificationModel::query()
                ->whereRelation(
                    'user_notification',
                    fn(Builder $builder) => $builder
                    ->where(
                        'user_id',
                        auth('student')->user()->id
                    )
                    ->where('read_at', null)
                )
                ->limit(5)
                ->orderBy('id', 'DESC')
                ->get();

        $resArr = [];
        foreach($data as $value){
            $category = NotificationCategory::where('id', $value->category_id)->first();
            // $tag = NotificationTag::query()
            //     ->whereRelation(
            //         'notificationTags',
            //         fn(Builder $builder) => $builder->whereRelation(
            //             'notification',
            //             fn(Builder $builder) => $builder
            //             ->where(
            //                 'id',
            //                 $course_id
            //             )
            //         )
            //     )
            //     ->get();
            $tag = 'Success';
            $generateResponse = [
                'colour' => $category->colour,
                'content' => $value->content,
                'id' => $value->id,
                'new_comments' => "0",
                'read_at' => null,
                'sent_at' => $value->sent_at,
                'tagTitle' => $tag,
                'title' => $value->title,
            ];
            array_push($resArr, $generateResponse);
        }

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $resArr
        ];
        return $res;
    }

}
