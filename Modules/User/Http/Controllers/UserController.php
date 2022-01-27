<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\User\Http\Requests\Store;
use Modules\User\Http\Requests\Update;
use Modules\User\Http\Resources\UserCollection;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;

class UserController extends Controller
{
    /**
     * @var UserRepositoryInterface
     */
    protected UserRepositoryInterface $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function index()
    {
        return UserResource::collection($this->userRepository->all());
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Store $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Store $request)
    {
        $request['password'] = Hash::make($request->password);

        $request->request->add(['created_by' => auth()->user()->id]);

        $user = DB::transaction(function () use ($request) {
            $user = $this->userRepository->create(
                $request->except(['password_confirmation', 'role'])
            );

            // Assigning the request role to user
            $user->assignRole($request->only('role'));

            return $user;
        });
        return $this->apiResponse(
            [
                'users' => UserResource::make($user)
            ],
            'User Created Successfully',
            statusCode: 201
        );
    }

    public function show($id)
    {
        if (!($user = $this->userRepository->findById($id))) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }
        return $this->apiResponse(['user' => UserResource::make($user)]);
    }

    public function update(Update $request, int $id)
    {
        if (!($user = $this->userRepository->findById($id))) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }

        $request->request->add(['updated_by' => auth()->user()->id]);

        DB::transaction(function () use ($user, $request, $id) {
            $this->userRepository->update(
                $id,
                $request->except(['role', 'user_id'])
            );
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
        $this->userRepository->changeStatusDisabled($id);
        return $this->apiResponse([], 'User deleted successfully');
    }
}
