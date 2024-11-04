<?php

namespace Modules\Role\Http\Controllers;

use Modules\Role\Http\Controllers;
use Modules\Role\Jobs\RolesCSVDownloadStart;
use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use App\Traits\ActivationAndDeactivationProcess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Permission\Entities\Permission;
use Modules\Role\Entities\Role;
use Modules\Role\Http\Requests\Store;
use Modules\Role\Http\Requests\TransferToNewRoleRequest;
use Modules\Role\Http\Requests\Update;
use Modules\Role\Http\Resources\RoleCollectionResource;
use Modules\Role\Http\Resources\RoleResource;
use Modules\Role\Repositories\Interfaces\ModelHasRoleRepositoryInterface;
use Modules\Role\Repositories\Interfaces\RoleRepositoryInterface;
use Modules\Role\Export\RolesExport;
use Throwable;

class RolesController extends Controller
{
    use ActivationAndDeactivationProcess, ActivityLog;

    /**
     * @var RoleRepositoryInterface
     */
    protected RoleRepositoryInterface $roleRepository;
    private ModelHasRoleRepositoryInterface $modelHasRoleRepo;

    public function __construct(
        RoleRepositoryInterface $roleRepository,
        ModelHasRoleRepositoryInterface $modelHasRoleRepo
    ) {
        $this->roleRepository = $roleRepository;
        $this->modelHasRoleRepo = $modelHasRoleRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return RoleCollectionResource::customCollection(
            $this->roleRepository->allWithSearch(
                ['*'],
                ['permissions', 'users'],
                request()?->has('rows') ? request('rows') : 15
            ),
            Permission::query()
                ->whereNull('parent_id')
                ->get()
        )->additional([
            'meta' => [
                'total' => $this->roleRepository->allWithSearchTotal(),
                'active_role' => $this->roleRepository->activeRole(),
                'deactive_role' => $this->roleRepository->deactiveRole(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->roleRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->roleRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->roleRepository->allWithSearchCountWithPreviousPageCursor(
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

    /**
     * @param Store $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add([
            'created_by' => auth()->user()->id,
            'updated_by' => auth()->user()->id,
            'guard_name' => 'sanctum'
        ]);

        $role = DB::transaction(function ($result) use ($request) {
            $role = $this->roleRepository->create(
                $request->except('permissions')
            );
            $role->syncPermissions($request->only('permissions'));
            return $role;
        });
        $permissions = Permission::whereIn('name', $request->permissions)->pluck('display_name')->implode(', ');
        $actionBy = auth()->user();
        activity()
            ->on($role)
            ->by($actionBy)
            ->withProperties([
                'role_name' => $role->name,
                'role_id' => $role->id
            ])
            ->event('Role Added')
            ->log(" Role Name : {$role->name}, <br> Role Permissions : {$permissions} ");

        return $this->apiResponse(
            [
                'role' => RoleResource::customMake(
                    $role->fresh(),
                    Permission::query()
                        ->whereNull('parent_id')
                        ->with(['children'])
                        ->get()
                )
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
        \Log::info($id);

        if (!($role = $this->roleRepository->findById($id))) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }

        $role->load(['permissions']);
        return $this->apiResponse([
            'role' => RoleResource::customMake(
                $role,
                Permission::query()
                    ->whereNull('parent_id')
                    ->with(['children'])
                    ->get()
            )
        ]);
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!($role = $this->roleRepository->findById($id))) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }
        if ($role->users()->count() > 0) {
            return $this->apiResponse(
                [],
                'Roles is assigned to users',
                'error',
                statusCode: 422
            );
        }
        $actionBy = auth()->user();
        activity()
            ->on($role)
            ->by($actionBy)
            ->withProperties([
                'role_id' => $role->id
            ])
            ->event('Role Deleted')
            ->log('Role Deleted');
        $this->roleRepository->delete($id);
        return $this->apiResponse([], 'Role deleted successfully');
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        $data = $this->roleRepository->searchRoles();
        if (!is_null(request('except'))) {
            $rejected = $data->reject(function ($item) {
                return $item['id'] == request('except');
            });
            return $this->apiResponse($rejected->values()->all());
        }
        return $this->apiResponse($data);
    }

    public function transferToOther(
        TransferToNewRoleRequest $request
    ): JsonResponse {
        if (
            $this->roleRepository
            ->findById($request->current_id)
            ?->users()
            ->count() > 0
        ) {
            $this->modelHasRoleRepo->updateTheRolesToNew(
                $request->current_id,
                $request->new_id
            );

            return $this->apiResponse([], 'Users updated with new role');
        }
        return $this->apiResponse([], 'Nothing to update');
    }

    /**
     * @return JsonResponse
     */
    public function searchRolesWithArray(): JsonResponse
    {
        return apiResponse($this->roleRepository->searchRolesWithArray());
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function changeStatus(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'roles_ids' => ['required', 'array'],
            'roles_ids.*' => ['exists:roles,id'],
            'comment' => ['required', 'string'],
            'status' => ['required', 'in:activate,deactivate']
        ])->validate();

        if ($request['status'] === 'deactivate') {
            Role::query()
                ->whereIn('id', $request['roles_ids'])
                ->update(['status' => Role::DEACTIVE]);

            // Deactivate Users
            $this->addActivityLogsAndComments(
                $request['roles_ids'],
                $request,
                'role_activation_and_deactivation',
                Role::class,
                'role deactivated',
                0
            );

            return apiResponse(
                [],
                'roles deactivated successfully',
                statusCode: 200
            );
        }

        Role::query()
            ->whereIn('id', $request['roles_ids'])
            ->update(['status' => Role::ACTIVE]);

        // Activate Users
        $this->addActivityLogsAndComments(
            $request['roles_ids'],
            $request,
            'role_activation_and_deactivation',
            Role::class,
            'role activated',
            1
        );

        return apiResponse([], 'roles activated successfully', statusCode: 200);
    }

    /**
     * @param Update $request
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(Update $request, $id): JsonResponse
    {
        if (!($role = $this->roleRepository->findById($id))) {
            return $this->apiResponse([], 'Role Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $currentPermissionNames = $role->permissions->pluck('name')
        ->toArray();
        DB::transaction(function ($result) use ($role, $id, $request) {
            $this->roleRepository->update(
                $id,
                $request->except('permissions', 'role_id')
            );
            $role->syncPermissions($request->only('permissions'));
        });
        $newPermissionNames = $request->permissions;


        $addedPermissions = array_diff($newPermissionNames, $currentPermissionNames);
        $addedPermissionsNames = Permission::whereIn('name', $addedPermissions)->pluck('display_name')->implode(', ');
        $removedPermissions = array_diff($currentPermissionNames, $newPermissionNames);
        $removedPermissionsNames = Permission::whereIn('name', $removedPermissions)->pluck('display_name')->implode(', ');
        $actionBy = auth()->user();
        $description = "The Role has been Updated";

        if (!empty($addedPermissionsNames)) {
            $description .= "<br> Added Permissions: " . $addedPermissionsNames;
        }

        if (!empty($removedPermissionsNames)) {
            $description .= "<br> Removed Permissions: " . $removedPermissionsNames;
        }
        activity()
            ->on($role)
            ->by($actionBy)
            ->withProperties([
                'role_name' => $role->name,
                'role_id' => $role->id
            ])
            ->event('Role Updated')
            ->log($description);

        return $this->apiResponse(
            [
                'role' => RoleResource::customMake(
                    $role->fresh(),
                    Permission::query()
                        ->whereNull('parent_id')
                        ->with(['children'])
                        ->get()
                )
            ],
            'Role updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function activity($id): mixed
    {
        if (!$this->roleRepository->findById($id)) {
            return apiResponse([], 'Role Not Found', 'error', 404);
        }
        return $this->logOfRole(
            $id,['id', 'description', 'causer_id', 'event', 'created_at']
            
        );
    }

    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();
        RolesCSVDownloadStart::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');

        return apiResponse('', 'Roles Csv file exporting started');
    }
}
