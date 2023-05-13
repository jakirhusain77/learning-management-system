<?php

namespace Modules\Permission\Http\Controllers;

use App\Http\Controllers\Controller;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Permission\Entities\Permission;
use Modules\Permission\Http\Resources\PermissionForRoleCreationResource;
use Modules\Permission\Http\Resources\PermissionResource;
use Modules\Permission\Repositories\Interfaces\PermissionRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use stdClass;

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

        $data = [];
        $result_object = new stdClass();
        foreach ($permissions as $value) {
            if ($value->parent_id === null) {
                $permis = $permissions->where('parent_id', $value->id)->all();
                $permission_value = [];
                foreach ($permis as $val) {
                    array_push($permission_value, $val->name);
                }
                $result_object->{$value->name} = $permission_value;
            } else {
                $parent = $permissions->where('id', $value->parent_id)->first();
                $permis = $permissions->where('parent_id', $value->id)->all();

                $data = [];

                if ($parent) {
                    if (!property_exists($result_object, $parent->name)) {
                        $result_object->{$parent->name} = [$value->name];
                    } else {
                        if (
                            in_array(
                                $value->name,
                                $result_object->{$parent->name}
                            )
                        ) {
                        } else {
                            array_push(
                                $result_object->{$parent->name},
                                $value->name
                            );
                        }
                    }
                }
            }
        }

        // check for lms
        if (!is_null(auth()->user()->edmingle_id)) {
            $lms = 'lms';
            $result_object->{$lms} = [$lms];
        }

        // add endpoint for parent route
        $url = '';
        if (!empty($result_object)) {
            foreach ($result_object as $key => $value) {
                $endpoint = Permission::where('name', $key)->first();
                $url = $endpoint->display_endpoint;
                if (!is_null($url)) {
                    $url = $endpoint->display_endpoint;
                    break;
                }
                // array_push($result_object->{$key}, $endpoint->display_endpoint);
            }
        }
        return $this->apiResponse([
            'permissions' => $result_object,
            'redirect_url' => $url
        ]);
    }
}
