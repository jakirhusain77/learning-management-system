<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use App\Models\User;
use Firebase\JWT\JWT;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\StudentBookACall\Jobs\AddUserToMeetingsAPI;
use Modules\User\Http\Requests\Store;
use Modules\User\Http\Requests\Update;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Http\Traits\UserNotificationsTrait;
use Modules\User\Http\Traits\UserTrait;
use Modules\User\Jobs\UnlinkUserConnection;
use Modules\User\Jobs\UpdateUserInOtherApp;
use Modules\User\Repositories\Interfaces\JobRoleMappingRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserEmailRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Throwable;

class UserController extends Controller
{
    use ActivityLog, UserTrait, UserNotificationsTrait;

    public function __construct(
        protected UserRepositoryInterface $userRepository,
        protected JobRoleMappingRepositoryInterface $userJobRoleMapRepo,
        protected UserEmailRepositoryInterface $userEmailRepository
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index()
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return UserResource::collection(
            $this->userRepository->allWithSearch(
                [
                    'id',
                    'status',
                    'title',
                    'first_name',
                    'last_name',
                    'email',
                    'phone',
                    'calendly_link',
                    'country_id',
                    'meeting_id',
                    'meeting_email',
                    'meeting_status',
                    'meeting_link_status'
                ],
                ['country'],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->userRepository->allWithSearchTotal(),
                'active_user' => $this->userRepository->activeUser(),
                'deactive_user' => $this->userRepository->deactiveUser(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function search_roles(): JsonResponse
    {
        return apiResponse($this->userRepository->searchRoles());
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

        $request->request->add(['created_by' => auth()->user()->id]);
        $request->request->add([
            'full_name' =>
            $request->title .
                ' ' .
                $request->first_name .
                ' ' .
                $request->last_name
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = $this->userRepository->create(
                $request->only([
                    'title',
                    'first_name',
                    'last_name',
                    'full_name',
                    'email',
                    'country_id',
                    'phone',
                    'calendly_link',
                    'password',
                    'kanboard_id',
                    'forum_text',
                    'forum_token_time',
                    'status',
                    'meeting_email',
                    'created_by',
                    'has_event'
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

            if (!is_null($request['meeting_email'])) {
                $this->userEmailRepository->create([
                    'user_id' => $user->id,
                    'email' => $request->meeting_email,
                    'domain' => env('OTHER_APP_DOMAIN_NAME')
                ]);

                UpdateUserInOtherApp::dispatch($request->email, $request->meeting_email);
            }
            // Assigning the request role to user
            $user->assignRole($request->only('role'));
            $this->log($user, auth()->user(), 'user created');

            return $user;
        });

        if (!is_null($request['meeting_email'])) {
            /** CHECK IF MEETING ID is there in Other App */
            $response = Http::post(env('OTHER_APP_URL') . '/api/v1/users/meeting-details', [
                'email' => $request->meeting_email
            ]);

            $data = $response->json();


            Log::info([
                'response' => $data,
                '__file__' => __FILE__,
                '__line__' => __LINE__,
            ]);


            if (isset($data['data']['meeting_id']) && $data['data']['meeting_id'] > 0) {
                $userMeetingUpdate = User::find($user->id);
                $userMeetingUpdate->meeting_id = $data['data']['meeting_id'];
                $userMeetingUpdate->meeting_status = $data['data']['meeting_status'];
                $userMeetingUpdate->meeting_link_status = 'secondary';
                $userMeetingUpdate->has_event = ($data['data']['has_event'] == 1) ? $data['data']['has_event'] : 0;

                $userMeetingUpdate->save();
            }
        }

        $user->refresh();

        // Dispatch the job after the transaction
        if (
            $request->is_instructor == "true" &&
            $user->meeting_id == null
        ) {
            try {
                AddUserToMeetingsAPI::dispatchSync($user);
            } catch (RequestException $exception) {
                return response()->json(['error' => $exception->getMessage()], 500);
            }
        }
        return $this->apiResponse(
            ['user' => UserResource::make($user->fresh())],
            'User Created Successfully',
            statusCode: 201
        );
    }

    /**
     * @param User $user
     * @return JsonResponse
     */
    public function show(User $user): JsonResponse
    {
        return $this->apiResponse(['user' => UserResource::make($user)]);
    }

    /**
     * @param Update $request
     * @param User $user
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(Update $request, User $user)
    {
        $request->request->add(['updated_by' => auth()->user()->id]);

        $request->request->add([
            'full_name' => ($request->title ?? $user->title) .
                ' ' .
                ($request->first_name ?? $user->first_name) .
                ' ' .
                ($request->last_name ?? $user->last_name)
        ]);

        DB::transaction(function () use ($user, $request) {
            $this->userRepository->update(
                $user->id,
                $request->only([
                    'title',
                    'first_name',
                    'last_name',
                    'full_name',
                    'email',
                    'country_id',
                    'phone',
                    'calendly_link',
                    'password',
                    'kanboard_id',
                    'forum_text',
                    'forum_token_time',
                    'status',
                    'meeting_email',
                    'updated_by',
                    'has_event'
                ])
            );


            if (!is_null($request['meeting_email'])) {
                $this->userEmailRepository->deleteUserEmailMapping(
                    $user->id
                );
                $this->userEmailRepository->create([
                    'user_id' => $user->id,
                    'email' => $request->meeting_email,
                    'domain' => env('OTHER_APP_DOMAIN_NAME')
                ]);
                if ($user->meeting_id != null) {
                    UpdateUserInOtherApp::dispatch($request->email, $request->meeting_email, $user->meeting_id, $user->meeting_status,$user->has_event);
                } else {
                    UpdateUserInOtherApp::dispatch($request->email, $request->meeting_email);
                }

                /** CHECK IF MEETING ID is there in Other App */
                $response = Http::post(env('OTHER_APP_URL') . '/api/v1/users/meeting-details', [
                    'email' => $request->meeting_email
                ]);

                $data = $response->json();

                Log::info([
                    'response' => $data,
                    '__file__' => __FILE__,
                    '__line__' => __LINE__,
                ]);

                if (isset($data['data']['meeting_id']) && $data['data']['meeting_id'] > 0) {
                    $userMeetingUpdate = User::find($user->id);
                    $userMeetingUpdate->meeting_id = $data['data']['meeting_id'];
                    $userMeetingUpdate->meeting_status = $data['data']['meeting_status'];
                    $userMeetingUpdate->meeting_link_status = 'secondary';
                    $userMeetingUpdate->has_event = ($data['data']['has_event'] == 1) ? $data['data']['has_event'] : 0;

                    $userMeetingUpdate->save();
                }
            } else {
                $this->userEmailRepository->deleteUserEmailMapping(
                    $user->id
                );

                Log::info([
                    'response' => $user,
                    '__file__' => __FILE__,
                    '__line__' => __LINE__,
                ]);

                if ($user->meeting_link_status == 'secondary') {

                    $userMeetingUpdate = User::find($user->id);
                    $userMeetingUpdate->meeting_id = null;
                    $userMeetingUpdate->meeting_status = null;
                    $userMeetingUpdate->meeting_link_status = null;

                    $userMeetingUpdate->save();
                }

                UnlinkUserConnection::dispatch($request->email);
            }

            $user->refresh();

            Log::info([
                'response' => $user,
                '__file__' => __FILE__,
                '__line__' => __LINE__,
            ]);

            if (
                $request->is_instructor == "true" &&
                $user->meeting_id == null
            ) {
                try {
                    AddUserToMeetingsAPI::dispatchSync($user);
                } catch (RequestException $exception) {
                    return response()->json(['error' => $exception->getMessage()], 500);
                }
            }

            if (!is_null($request['job_roles'])) {
                $del = $this->userJobRoleMapRepo->deleteJobRoleMapping(
                    $user->id
                );
                foreach ($request['job_roles'] as $job_role) {
                    $jobMap = $this->userJobRoleMapRepo->create([
                        'user_id' => $user->id,
                        'job_role_id' => $job_role
                    ]);
                }
            }
            $user->fresh()?->syncRoles([$request->only('role')]);
        });

        // if ($request->is_instructor == "true") {
        //     try {
        //         AddUserToMeetingsAPI::dispatchSync($user);
        //     } catch (RequestException $exception) {
        //         return response()->json(['error' => $exception->getMessage()], 500);
        //     }
        // }
        return $this->apiResponse(
            ['user' => UserResource::make($user->fresh())],
            'User updated successfully'
        );
    }

    /**
     * @param User $user
     * @return JsonResponse
     */
    public function destroy(User $user): JsonResponse
    {
        $this->userRepository->delete($user->id);
        return $this->apiResponse([], 'User deleted successfully');
    }

    public function get_lms()
    {
        $issuedAt = time();
        $expire = $issuedAt + 36000; //Plus 2 minutes of issuing the token
        //Generate key
        $payload = [
            'iss' => 'Online JWT Builder',
            'iat' => $issuedAt,
            'exp' => $expire,
            'first_name' => auth()->user()->first_name,
            'last_name' => auth()->user()->last_name,
            'email' => auth()->user()->email
            // "contact_number" => auth()->user()->phone
        ];
        $token = [
            'key' => JWT::encode($payload, env('LMS_SECRET'))
        ];
        return $token;
        // return JWT::encode($payload, "ei2CwkRWxSz7P1vHr9OdI4p8VNfnYut3");
    }
}
