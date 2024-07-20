<?php

namespace Modules\User\Http\Traits;

use App\Models\User;
use App\Traits\ActivationAndDeactivationProcess;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\User\Http\Resources\UserSearchResource;
use Modules\User\Jobs\UserCSVDownloadStart;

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
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->userRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->userRepository->allWithSearchCountWithPreviousPageCursor(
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
            BookACallMeeting::where('instructor_id', $user->id)
                ->where('start_time', '>', Carbon::now('UTC'))
                ->update(['meeting_status' => 'CANCELLED']);

            // Call third-party API to deactivate user if meeting_id is not null
            if ($user->meeting_id !== null) {
                $baseApiUrl = env('MEETING_API_BASE_URL');
                $deactivateEndpoint = "{$baseApiUrl}user-delete/{$user->meeting_id}";
                $apiResponse = Http::get($deactivateEndpoint);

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

}
