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
                'total' => $this->userRepository->searchUsersCount(),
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
            UserSearchResource::collection($this->userRepository->searchUsersWithArray())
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
        return $this->logListOfUser(['id', 'description', 'causer_id', 'created_at'], $id);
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
        $permissions = auth()->user()?->getAllPermissions()->map(function (
            $permission
        ) {
            return $permission->name;
        });
        return apiResponse(['permissions' => $permissions]);
    }
}
