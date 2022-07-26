<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Http\Requests\LoginRequest;
use Spatie\Activitylog\Contracts\Activity;

class AuthController extends Controller
{
    /**
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', $request->email)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.']
            ]);
        }

        // activity log
        $std = new User();
        $activity = activity()
            ->causedBy($std)
            ->performedOn($std)
            ->tap(function (Activity $activity) use ($user) {
                $activity->causer_id = $user->id;
            })
            ->log('log in');

        return $this->apiResponse(
            data: [
                'email' => $user->email,
                'title' => $user->title,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'token' => $user->createToken(
                    $user->first_name,
                    rememberMe: $request->remember_me
                )->plainTextToken
            ],
            message: 'User logged in successful'
        );
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function destroy(Request $request): JsonResponse
    {
        // activity log
        $std = new User();
        $activity = activity()
            ->causedBy($std)
            ->performedOn($std)
            ->tap(function (Activity $activity) {
                $activity->causer_id = auth()->user()->id;
            })
            ->log('log out');
        auth()
            ->user()
            ->tokens()
            ->delete();
        return $this->apiResponse([], 'User logged out successfully');
    }
}
