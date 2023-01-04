<?php

namespace Modules\Notification\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Notification\Http\Resources\NotificationResource;
use Modules\Notification\Http\Traits\NotificationTrait;

class NotificationController extends Controller
{
    use NotificationTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return NotificationResource::collection(
            $this->notificationRepo->allWithSearch(
                ['*'],
                [
                    'category',
                    'tags.notificationTag',
                    'channel.notification_channel',
                    'course_notification.courses',
                    'batch_notification.batches',
                    'package_notification.packages'
                ],
                request()?->has('rows') ? request('rows') : 15
            )
        )->additional([
            'meta' => [
                'total_notification' => $this->notificationRepo->total_notification(),
                'total_pending_notification' => $this->notificationRepo->total_pending_notification(),
                'total_sent_notification' => $this->notificationRepo->total_sent_notification(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }
}
