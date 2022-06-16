<?php

namespace Modules\User\Http\Traits;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

trait UserNotificationsTrait
{
    /**
     * @return LengthAwarePaginator
     */
    public function notifications(): LengthAwarePaginator
    {
        return auth()->user()?->notifications()
            ->when(!is_null(request('search')), function ($query) {
                $query->where('data', 'LIKE', '%' . request('search') . '%');
            })
            ->paginate(15);
    }

    /**
     * @param
     * @return JsonResponse
     */
    public function undReadNotifications(): JsonResponse
    {
        $notifications = auth()->user()?->unreadNotifications();
        return apiResponse([
            'notifications' => $notifications
                ->limit(5)
                ->get(['id', 'type', 'data', 'read_at', 'created_at']),
            'notifications_count' => $notifications->count()
        ]);
    }

    /**
     * @param
     * @return JsonResponse
     */
    public function markAsReadAll(): JsonResponse
    {
        auth()->user()?->unreadNotifications->markAsRead();
        return apiResponse('', 'Notifications marked as read');
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function markSingleAsRead($id): JsonResponse
    {
        $notifications = auth()->user()?->unreadNotifications()
            ->where('id', $id)
            ->where('notifiable_type', User::class)
            ->get();
        if ($notifications->count() > 0) {
            $notifications->markAsRead();
            return apiResponse('', 'Notification marked as read');
        }
        return apiResponse('', 'No Notification exists');
    }
}
