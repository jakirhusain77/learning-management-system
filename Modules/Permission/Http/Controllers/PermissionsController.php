<?php

namespace Modules\Permission\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Permission\Entities\Permission;
use Modules\Permission\Http\Resources\PermissionForRoleCreationResource;
use Modules\Permission\Http\Resources\PermissionResource;
use Modules\Permission\Repositories\Interfaces\PermissionRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;

class PermissionsController extends Controller
{
    protected PermissionRepositoryInterface $permissionRepository;
    private UserRepositoryInterface $userRepo;

    /**
     * @param PermissionRepositoryInterface $permissionRepository
     * @param UserRepositoryInterface $userRepo
     */
    public function __construct(
        PermissionRepositoryInterface $permissionRepository,
        UserRepositoryInterface $userRepo
    ) {
        $this->permissionRepository = $permissionRepository;
        $this->userRepo = $userRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return PermissionResource::collection(
            $this->permissionRepository->all()
        );
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function listForRoleCreation(): AnonymousResourceCollection
    {
        return PermissionForRoleCreationResource::collection(
            $this->permissionRepository->allPermissionsWhichAreOnlyParent()
        );
    }

    /**
     * @return JsonResponse
     */
    public function userPermissions($id = null)
    {
        if (empty($id)) {
            $id = auth()->user()->id;
        }

        if (!($user = $this->userRepo->findById($id))) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }

        $permissions = $user->getAllPermissions();
        $responsePermissions = [];

        $allPermissions = Permission::query()
            ->whereNull('parent_id')
            ->get();

        foreach ($allPermissions as $permission) {
            $childPermissions = $permissions
                ->where('parent_id', $permission->id)
                ->pluck('name');
            if ($childPermissions->count() > 0) {
                $responsePermissions[$permission->name] = $childPermissions->toArray();
            }
        }

        // check for lms
        if (!is_null(auth()->user()->edmingle_id)) {
            $lms = 'lms';
            $responsePermissions[$lms] = [$lms];
        }

        // Check for Scheduling Application Meeting

        if (
            is_null(auth()->user()->meeting_id)  ||
            auth()->user()->meeting_status != 'Completed'
        ) {
            unset($responsePermissions['Schedule_My_Meeting_Managment']);
        }

        return apiResponse([
            'permissions' => $responsePermissions,
            'redirect_url' => $permissions->first()->display_endpoint ?? ''
        ]);
    }
}
