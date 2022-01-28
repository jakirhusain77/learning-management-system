<?php

namespace Modules\Role\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Role\Http\Requests\Store;
use Modules\Role\Http\Requests\Update;
use Modules\Role\Http\Resources\RoleResource;
use Modules\Role\Repositories\Interfaces\RoleRepositoryInterface;

class RolesController extends Controller
{
    /**
     * @var RoleRepositoryInterface
     */
    protected RoleRepositoryInterface $roleRepository;

    public function __construct(RoleRepositoryInterface $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $roles = $this->roleRepository->all();

        return RoleResource::collection($roles);
    }

    /**
     * @param Store $request
     * @return JsonResponse
     * @throws \Throwable
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add([
            'created_by' => auth()->user()->id,
            'updated_by' => auth()->user()->id,
            'guard_name' => 'web'
        ]);

        $role = DB::transaction(function ($result) use ($request) {
            $role = $this->roleRepository->create(
                $request->except('permissions')
            );
            $role->syncPermissions($request->only('permissions'));
            return $role;
        });

        return $this->apiResponse(
            [
                'role' => RoleResource::make($role)
            ],
            'Roles created successfully',
            statusCode: 201
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        if (!($role = $this->roleRepository->findById($id))) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }
        return $this->apiResponse(['role' => RoleResource::make($role)]);
    }

    /**
     * @param Update $request
     * @param $id
     * @return JsonResponse
     * @throws \Throwable
     */
    public function update(Update $request, $id): JsonResponse
    {
        if (!($role = $this->roleRepository->findById($id))) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);

        DB::transaction(function ($result) use ($role, $id, $request) {
            $this->roleRepository->update(
                $id,
                $request->except('permissions', 'role_id')
            );
            $role->syncPermissions($request->only('permissions'));
        });

        return $this->apiResponse(
            ['role' => RoleResource::make($role->fresh())],
            'Role updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->roleRepository->findById($id)) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }
        $this->roleRepository->delete($id);
        return $this->apiResponse([], 'Role deleted successfully');
    }
}
