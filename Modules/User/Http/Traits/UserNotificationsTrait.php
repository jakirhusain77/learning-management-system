<?php

namespace Modules\User\Http\Traits;

use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\User\Http\Resources\UserNotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

trait UserNotificationsTrait
{
    /**
     * @return AnonymousResourceCollection
     */
    public function notifications(): AnonymousResourceCollection
    {
        $rows = request()?->has('rows') ? request('rows') : 15;
        return UserNotificationResource::collection(
            auth()
                ->user()
                ?->notifications()
                ->when(!is_null(request('search')), function ($query) {
                    $query->where(
                        'data',
                        'LIKE',
                        '%' . request('search') . '%'
                    );
                })
                ->latest('created_at')
                ->cursorPaginate($rows)
        )->additional([
            'meta' => [
                'total' => auth()
                    ->user()
                    ?->notifications()
                    ->when(!is_null(request('search')), function ($query) {
                        $query->where(
                            'data',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
                    ->count(),
                'range' => $this->calculateRangeForsCursor($rows)
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForsCursor($rows): array
    {
        $totalRecordsCount = auth()
            ->user()
            ?->notifications()
            ->when(!is_null(request('search')), function ($query) {
                $query->where('data', 'LIKE', '%' . request('search') . '%');
            })
            ->count();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = auth()
                    ->user()
                    ?->notifications()
                    ->when(!is_null(request('search')), function ($query) {
                        $query->where(
                            'data',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    })
                    ->where('created_at', '>=', $cursor->created_at)
                    ->count();
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = auth()
                ->user()
                ?->notifications()
                ->when(!is_null(request('search')), function ($query) {
                    $query->where(
                        'data',
                        'LIKE',
                        '%' . request('search') . '%'
                    );
                })
                ->where('created_at', '<=', $cursor->created_at)
                ->count();
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    /**
     * @param
     * @return JsonResponse
     */
    
    public function unreadNotifications(): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return apiResponse(['message' => 'User not authenticated.'], 401);
        }

        $notifications = $user->unreadNotifications();

        return apiResponse([
            'notifications' => $notifications->limit(5)->get(['id', 'type', 'data', 'read_at', 'created_at']),
            'notifications_count' => $notifications->count(),
        ]);
    }

    /**
     * @param
     * @return JsonResponse
     */
    public function markAsReadAll(): JsonResponse
    {
        auth()
            ->user()
            ?->unreadNotifications->markAsRead();
        return apiResponse('', 'Notifications marked as read');
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function markSingleAsRead($id): JsonResponse
    {
        $notifications = auth()
            ->user()
            ?->unreadNotifications()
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
