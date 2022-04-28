<?php

namespace Modules\Notification\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Notification\Http\Resources\StudentNotificationResource;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;

trait NotificationTrait{
    private NotificationRepositoryInterface $NotificationRepository;

    public function __construct(
        NotificationRepositoryInterface $NotificationRepository,
    ) {
        $this->NotificationRepository = $NotificationRepository;
    }

    public function create_notification_for_specific_range(Request $request)
    {
        $result = [
            'student_id' => explode(",",$request->student_id[0])
        ];
        return $result;
    }

    /**
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function create_notification_for_all()
    {
        $student = StudentNotificationResource::collection(
            $this->NotificationRepository->allWithSearchStudent()
        );
        $res = $student->map(function($item, $key){
            return $item->id;
        });
        $result = [
            'student_id' => $res
        ];
        return $result;
    }
}