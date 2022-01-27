<?php

namespace Modules\Role\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
    public function index()
    {
        $roles = $this->roleRepository->all();

        return RoleResource::collection($roles);
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request)
    {
        $request->request->add([
            'created_by' => auth()->user()->id,
            'updated_by' => auth()->user()->id
        ]);

        return $this->apiResponse(
            [
                'role' => RoleResource::make(
                    $this->roleRepository->create($request->all())
                )
            ],
            'Roles created successfully',
            statusCode: 201
        );
    }

    public function show($id)
    {
        if (!($role = $this->roleRepository->findById($id))) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }
        return $this->apiResponse([
            'role' => RoleResource::make($role)
        ]);
    }

    public function update(Update $request, $id)
    {
        if (!($role = $this->roleRepository->findById($id))) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }
        $request->request->add([
            'updated_by' => auth()->user()->id
        ]);
        $this->roleRepository->update($id, $request->except('role_id'));
        return $this->apiResponse(
            ['user' => RoleResource::make($role->fresh())],
            'Role updated successfully'
        );
    }

    public function destroy($id)
    {
        //
    }
}
