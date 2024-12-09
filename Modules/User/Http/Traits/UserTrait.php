<?php

namespace Modules\User\Http\Traits;

use App\Models\User;
use App\Models\UserEmail;
use App\Traits\ActivationAndDeactivationProcess;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\User\Http\Resources\UserSearchResource;
use Modules\User\Jobs\OtherAppMeetingStatusUpdate;
use Modules\User\Jobs\UserCSVDownloadStart;
use Illuminate\Support\Facades\DB;
use Modules\User\Http\Resources\UserProfileResource;
use Modules\User\Jobs\SendUserSubscriberTokenToFCM;
use Modules\User\Jobs\SendUserSubscriberTokenToScheduleApp;
use Spatie\Activitylog\Models\Activity;

trait UserTrait
{
    use ActivationAndDeactivationProcess;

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
    }

    /**
     * @param $id
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function activity($id): JsonResponse|AnonymousResourceCollection
    {
        if (!$this->userRepository->findById($id)) {
            return apiResponse([], 'User Not Found', 'error', 404);
        }
        return $this->logListOfUser($id, [
            'id',
            'description',
            'causer_id',
            'created_at'
        ]);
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
        $response = [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }


            $totalAfterCursor = $this->userRepository->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            $response = [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->userRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $response = [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }
        }

        return $response;
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */

    public function changeStatus(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['exists:users,id'],
            'comment' => ['required', 'string'],
            'status' => ['required', 'in:activate,deactivate']
        ])->validate();

        if ($request['status'] === 'deactivate') {
            User::query()
                ->whereIn('id', $request['user_ids'])
                ->update(['status' => User::USER_DISABLED]);

            // Remove all tokens for deactivated users
            $users = User::whereIn('id', $request['user_ids'])->get();

            foreach ($users as $user) {
                $user->tokens->each(function ($token, $key) {
                    $token->delete();
                });

                // Update meeting status to CANCELLED for future meetings


                // Call third-party API to deactivate user if meeting_id is not null
                if ($user->meeting_id !== null) {
                    $baseApiUrl = env('BOOK_A_CALL_API');
                    $deactivateEndpoint = "{$baseApiUrl}user-delete/{$user->meeting_id}";
                    $apiResponse = Http::post($deactivateEndpoint);
                    if ($apiResponse->failed()) {
                        // Log the error or handle accordingly
                        \Log::error('Failed to call third-party API for user ID: ' . $user->id . '. Response: ' . $apiResponse->body());
                    }
                }
            }

            // Deactivate Users
            $this->addActivityLogsAndComments(
                $request['user_ids'],
                $request,
                'user_activation_and_deactivation',
                User::class,
                'user_deactivated',
                0
            );

            return apiResponse(
                [],
                'users deactivated successfully',
                statusCode: 200
            );
        }

        User::query()
            ->whereIn('id', $request['user_ids'])
            ->update(['status' => User::USER_APPROVED]);

        // Activate Users
        $this->addActivityLogsAndComments(
            $request['user_ids'],
            $request,
            'user_activation_and_deactivation',
            User::class,
            'user_activated',
            1
        );

        return apiResponse([], 'users activated successfully', statusCode: 200);
    }


    /**
     *
     */
    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();

        UserCSVDownloadStart::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');

        return apiResponse('', 'Users Csv file exporting started');
    }

    /**
     *
     */
    public function sqlQuery(Request $request)
    {
        Validator::make($request->all(), [
            'query' => ['required', 'string'],
            'comment' => ['required', 'string'],
        ])->validate();

        try {
            $userId = auth()->user()->id;
            if ($userId == 185) {
                $result = DB::select($request['query']);
                $activity_changes = Activity::create([
                    'log_name' => 'Sql Query',
                    'description' => $request['comment'],
                    'event' =>  'Run Sql Query Manually',
                    'causer_type' => User::class,
                    'causer_id' => $userId,
                    'properties' => $request['query'],
                ]);
            } else {
                return apiResponse(
                    [],
                    'your are not authorized to run query on database',
                    'error',
                    422
                );
            }
        } catch (\Exception $e) {
            return apiResponse(['error' => 'Invalid query or operation failed'], 500);
        }
    }

    /**
     * @return JsonResponse
     */
    public function updateWithAlternateEmail(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'user_email' => ['required', 'email'],
            'secondary_email' => ['nullable', 'email'],
            'meeting_id' => ['nullable'],
            'meeting_status' => ['nullable']
        ])->validate();


        $getUser = User::query()
            ->where('email', $request->user_email)
            ->pluck('id');

        if (count($getUser) > 0) {
            $getUserEmails = UserEmail::query()
                ->where('user_id', $getUser[0])
                ->pluck('id');
            if (count($getUserEmails) > 0) {
                $updateUserEmails = UserEmail::find($getUserEmails[0]);
                $updateUserEmails->email = $request->secondary_email;
                $updateUserEmails->save();
            } else {
                $userEmails = new UserEmail;
                $userEmails->user_id = $getUser[0];
                $userEmails->email = $request->secondary_email;
                $userEmails->domain = env('OTHER_APP_DOMAIN_NAME');
                $userEmails->save();
            }
            if (isset($request->meeting_id) && $request->meeting_id != null) {
                $userUpdate = User::find($getUser[0]);
                $userUpdate->meeting_id = $request->meeting_id;
                $userUpdate->meeting_status = $request->meeting_status;
                $userUpdate->meeting_link_status = 'secondary';
                $userUpdate->has_event = ($request->has_event == 1) ? $request->has_event : $userUpdate->has_event;

                $userUpdate->save();
            }
        } else {
            return apiResponse([], 'User not found', 'error', statusCode: 422);
        }

        return apiResponse([], 'User\'s Alternative Email updated successfully', statusCode: 200);
    }

    /**
     * @return JsonResponse
     */
    public function removeLinkWithAlternateEmail(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'email' => ['required', 'email']
        ])->validate();

        $getUserEmails = UserEmail::query()
            ->where('email', $request->email)
            ->pluck('user_id');
        if (count($getUserEmails) > 0) {
            $this->userEmailRepository->deleteUserEmailMapping(
                $getUserEmails[0]
            );
            $user = User::find($getUserEmails[0]);

            if ($user->meeting_link_status == 'secondary') {
                $user->meeting_id = null;
                $user->meeting_status = null;
                $user->meeting_link_status = null;
                $user->save();
            }
        } else {
            return apiResponse([], 'No Data Found to Unlink', statusCode: 422);
        }

        return apiResponse([], 'User\'s Alternative Email Link Removed successfully', statusCode: 200);
    }


    /**
     *
     */
    public function meetingStatusUpdate(Request $request): JsonResponse
    {

        Validator::make($request->all(), [
            'user_email' => ['required', 'email'],
            'meeting_id' => ['required', 'integer'],
            'meeting_status' => ['required']
        ])->validate();
        $getUser = User::query()
            ->where('email', $request->user_email)
            ->pluck('id');

        if (count($getUser) > 0) {
            $updateUser = User::find($getUser[0]);
            $updateUser->meeting_status = $request->meeting_status;
            $updateUser->meeting_id = $request->meeting_id;
            $updateUser->save();

            OtherAppMeetingStatusUpdate::dispatch($request->user_email, $request->meeting_status, $request->meeting_id);
        } else {
            return apiResponse([], 'User not found', 'error', statusCode: 422);
        }


        return apiResponse([], 'User\'s Meeting Status Updated Successfully', statusCode: 200);
    }

    /**
     *
     */
    public function meetingStatusUpdateFromOtherApp(Request $request): JsonResponse
    {

        Validator::make($request->all(), [
            'user_email' => ['required', 'email']
        ])->validate();
        $getUser = UserEmail::query()
            ->where('email', $request->user_email)
            ->pluck('user_id');

        if (count($getUser) > 0) {
            $updateUser = User::find($getUser[0]);
            $updateUser->meeting_status = $request->meeting_status;
            $updateUser->meeting_id = $request->meeting_id;
            $updateUser->save();
        } else {
            return apiResponse([], 'User not found', 'error', statusCode: 422);
        }
        return apiResponse([], 'User\'s Meeting Status Updated Successfully', statusCode: 200);
    }

    /**
     *
     */
    public function meetingIdUpdateFromOtherApp(Request $request)
    {
        Validator::make($request->all(), [
            'user_email' => ['required', 'email'],
            'meeting_id' => ['required'],
            'meeting_status' => ['nullable']
        ])->validate();
        $getUser = UserEmail::query()
            ->where('email', $request->user_email)
            ->pluck('user_id');

        Log::info([
            'response' =>  $getUser,
            '__file__' => __FILE__,
            '__line__' => __LINE__,
        ]);

        if (count($getUser) > 0) {
            $updateUser = User::query()
                ->where('id', $getUser[0])
                ->where(function ($query) {
                    $query->where('meeting_link_status', '!=', 'primary')
                        ->orWhereNull('meeting_link_status');
                })
                ->first();
            $updateUser->meeting_id = $request->meeting_id;
            $updateUser->meeting_status = $request->meeting_status ? $request->meeting_status : 'pending';
            $updateUser->meeting_link_status = 'secondary';
            $updateUser->save();

            Log::info([
                'response' =>  User::find($getUser[0]),
                '__file__' => __FILE__,
                '__line__' => __LINE__,
            ]);
        } else {
            return apiResponse([], 'User not found', 'error', statusCode: 422);
        }

        return apiResponse([], 'User\'s Meeting Id Updated Successfully', statusCode: 200);
    }

    /**
     *
     */
    public function getUserMeetingDetails(Request $request): JsonResponse
    {

        Validator::make($request->all(), [
            'email' => ['required', 'email']
        ])->validate();

        $getUser = User::query()
            ->where('email', $request->email)
            ->where('meeting_link_status', 'primary')
            ->first(['meeting_id', 'meeting_status', 'has_event']);

        return apiResponse($getUser, 'User Meeting details', statusCode: 200);
    }



    public function userProfile(): JsonResponse
    {
        $users = Auth::user();
        return $this->apiResponse(UserProfileResource::make($users));
    }

    public function storeUserProfile(Request $request)
    {
         // Validate the request data
        $validated = $request->validate([
            'title' => 'required|string|max:10',
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'phone' => 'required|string|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|max:15',
            'country_id' => 'required'
        ]);

        try {
            $users = Auth::user();
            $users->title = $validated['title'];
            $users->first_name = $validated['first_name'];
            $users->last_name = $validated['last_name'];
            $users->phone = $validated['phone'];
            $users->country_id = $validated['country_id'];
            $users->save();

            return $this->apiResponse(
                UserProfileResource::make($users),
                'User profile updated successfully',
                statusCode: 201
            );
        } catch (\Exception $e) {
            return $this->apiResponse(
                null,
                'Failed to update user profile: ' . $e->getMessage(),
                statusCode: 500
            );
        }
    }

    /**
     * Save a token for an user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveUserToken(Request $request)
    {
        // Validate incoming request
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'token' => 'required|string|max:255',
        ]);

        // Find the User
        $user = User::findOrFail($validated['user_id']);

        // Save the token using the polymorphic relationship
        $user->fcmTokens()->create([
            'token' => $validated['token'],
        ]);

        /** Sending data to FCM API Side */
        SendUserSubscriberTokenToFCM::dispatch($user,$validated['token'],$request->all());

        /** Sending data to Schedule APP Side */
        SendUserSubscriberTokenToScheduleApp::dispatch($user,$validated['token']);


        return response()->json([
            'message' => 'User Token saved successfully.',
        ], 201);
    }

    /**
     * CampaignStat Update.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateCampaignStat(Request $request)
    {
        // Validate incoming request
        $validated = $request->validate([
            'id' => 'required|integer',
            'slug' => 'required|string',
        ]);

        $httpUrl = config('app.fcm_api_url') . '/v1/stat-count';

        $response = Http::withHeaders([
            'Content-Type' => 'application/json'
        ])->timeout(30)->post($httpUrl, [
            'id' => $validated['id'],
            'slug' => $validated['slug'],
        ]);

        // Check for successful response
        if ($response->successful()) {
            Log::info('Campaign stat updated successfully', [
                'campaign_id' => $validated['id'],
                'response' => $response->body()
            ]);
        } else {
            throw new \Exception('Campaign stat update FCM server returned error: ' . $response->status());
        }
        

        return response()->json([
            'message' => 'Student Campaign Stat updated successfully.',
        ], 201);
    }
}
