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
        return auth()->user()?->notifications()->paginate(15);
    }

    /**
     * @param
     * @return JsonResponse
     */
    public function undReadNotifications(): JsonResponse
    {
        $notifications = auth()->user()?->unreadNotifications()
            ->limit(5)
            ->get(['id', 'type', 'data', 'read_at', 'created_at']);
        return apiResponse([
            'notifications' => $notifications,
            'notifications_count' => $notifications->count()
        ]);
    }
}
