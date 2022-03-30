<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Modules\User\Http\Requests\Store;
use Modules\User\Http\Requests\Update;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Http\Resources\UserSearchResource;
use Modules\User\Repositories\Interfaces\JobRoleMappingRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Throwable;

class UserController extends Controller
{
    use ActivityLog;

    /**
     * @var UserRepositoryInterface
     */
    protected UserRepositoryInterface $userRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        JobRoleMappingRepositoryInterface $userJobRoleMapRepo
    ) {
        $this->userRepository = $userRepository;
        $this->userJobRoleMapRepo = $userJobRoleMapRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection($this->userRepository->allWithSearch());
    }

    /**
     * StoreAndUpdate a newly created resource in storage.
     *
     * @param Store $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(Store $request): JsonResponse
    {
        $request['password'] = Hash::make($request->password);

        $request->request->add(['created_by' => auth('sanctum')->user()->id]);

        $user = DB::transaction(function () use ($request) {
            $user = $this->userRepository->create(
                $request->only([
                    'title',
                    'first_name',
                    'last_name',
                    'email',
                    'country_code',
                    'phone',
                    'password',
                    'kanboard_id',
                    'forum_text',
                    'forum_token_time',
                    'status',
                    'created_by'
                ])
            );

            if (!is_null($request['job_roles'])) {
                foreach ($request['job_roles'] as $job_role) {
                    $jobMap = $this->userJobRoleMapRepo->create([
                        'user_id' => $user->id,
                        'job_role_id' => $job_role
                    ]);
                }
            }

            // Assigning the request role to user
            $user->assignRole($request->only('role'));
            $this->log($user, auth()->user(), 'user created');
            return $user;
        });
        return $this->apiResponse(
            ['user' => UserResource::make($user->fresh())],
            'User Created Successfully',
            statusCode: 201
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        if (!($user = $this->userRepository->findById($id))) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }
        return $this->apiResponse(['user' => UserResource::make($user)]);
    }

    /**
     * @param Update $request
     * @param int $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(Update $request, int $id): JsonResponse
    {
        if (!($user = $this->userRepository->findById($id))) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }

        $request->request->add(['updated_by' => auth()->user()->id]);

        DB::transaction(function () use ($user, $request, $id) {
            $this->userRepository->update(
                $id,
                $request->only([
                    'title',
                    'first_name',
                    'last_name',
                    'email',
                    'country_code',
                    'phone',
                    'password',
                    'kanboard_id',
                    'forum_text',
                    'forum_token_time',
                    'status',
                    'updated_by'
                ])
            );
            if (!is_null($request['job_roles'])) {
                $del = $this->userJobRoleMapRepo->deleteJobRoleMapping($id);
                foreach ($request['job_roles'] as $job_role) {
                    $jobMap = $this->userJobRoleMapRepo->create([
                        'user_id' => $id,
                        'job_role_id' => $job_role
                    ]);
                }
            }
            $user->fresh()->syncRoles([$request->only('role')]);
        });

        return $this->apiResponse(
            ['user' => UserResource::make($user->fresh())],
            'User updated successfully'
        );
    }

    public function destroy($id)
    {
        if (!$this->userRepository->findById($id)) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }
        $this->userRepository->delete($id);
        return $this->apiResponse([], 'User deleted successfully');
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function activity($id): JsonResponse
    {
        if (!$this->userRepository->findById($id)) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }
        return $this->apiResponse(
            $this->logListOfAuthUser(['id', 'description', 'causer_id'], $id)
        );
    }

    /**
     * @return JsonResponse
     */
    public function permissions(): JsonResponse
    {
        $permissions = auth()
            ->user()
            ->getAllPermissions()
            ->map(function ($permission) {
                return $permission->name;
            });
        return $this->apiResponse(['permissions' => $permissions]);
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse(
            UserSearchResource::collection($this->userRepository->searchUsers())
        );
    }

    /**
     * @throws \Exception
     */
    public function countries()
    {
        if (Cache::has('countries')) {
            return Cache::get('countries');
        }
        $response = Http::get('https://restcountries.com/v3.1/all?fields=cca2');
        $collection = $response->collect();
        $collection->reject(function ($item) {
            return $item['cca2'] = 'IN';
        });
        $collection->prepend(['cca2' => 'IN']);
        Cache::forever('countries', $collection->values()->all());
        return $collection->values()->all();
    }
}
