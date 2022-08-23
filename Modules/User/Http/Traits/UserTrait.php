<?php

namespace Modules\User\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\User\Http\Resources\UserSearchResource;

trait UserTrait
{
    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return UserSearchResource::collection(
            $this->userRepository->searchUsers()
        )->additional([
            'meta' => [
                'total' => $this->userRepository->searchUsersCount()
            ]
        ]);
        // return apiResponse(
        //     UserSearchResource::collection($this->userRepository->searchUsers())
        // );
    }

    /**
     * @return JsonResponse
     */
    public function searchUsersWithArray(): JsonResponse
    {
        return apiResponse(
            UserSearchResource::collection(
                $this->userRepository->searchUsersWithArray()
            )
        );
        // return apiResponse($this->userRepository->searchUsersWithArray());
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function activity($id): mixed
    {
        if (!$this->userRepository->findById($id)) {
            return apiResponse([], 'User Not Found', 'error', 404);
        }
        return $this->logListOfUser(
            ['id', 'description', 'causer_id', 'created_at'],
            $id
        );
        // return $this->logListOfAuthUser(['id', 'description', 'causer_id'], $id);
        // return apiResponse(
        //     $this->logListOfAuthUser(['id', 'description', 'causer_id'], $id)
        // );
    }

    /**
     * @return JsonResponse
     */
    public function permissions(): JsonResponse
    {
        $permissions = auth()
            ->user()
            ?->getAllPermissions()
            ->map(function ($permission) {
                return $permission->name;
            });
        return apiResponse(['permissions' => $permissions]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->userRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->userRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->userRepository->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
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
}
