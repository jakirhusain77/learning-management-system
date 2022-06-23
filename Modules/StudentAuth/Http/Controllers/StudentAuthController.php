<?php

namespace Modules\StudentAuth\Http\Controllers;

use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Modules\Student\Entities\Student;
use Modules\StudentAuth\Http\Requests\LoginRequest;
use Spatie\Activitylog\Contracts\Activity;

class StudentAuthController extends Controller
{
    /**
     * @param LoginRequest $request
     * @return mixed
     */
    public function store(LoginRequest $request): mixed
    {
        $user = Student::query()
            ->where('email', $request->userName)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            $res = [
                'status' => 0,
                'message' => 'Invalid Login Credentials'
            ];
        } else {

            $forumAthenicate = vanilla_authenticate($request->userName, $request->password, $user->full_name);


            if ($forumAthenicate) {
                $msg = 'Forum success login';
            } else {
                $msg = 'Forum noy success login';
            }

            // activity log
            $std = new Student();
            $activity = activity()
                ->causedBy($std)
                ->performedOn($std)
                ->tap(function(Activity $activity){
                    $activity->causer_id = auth('student')->user()->id;
                })
                ->log('logged_in');

            $res = [
                "message" => "User logged in successful",
                "status" => 1,
                "token" => $user->createToken($user->full_name)->plainTextToken,
                "userInfo" => array(
                    "email" => $user->email,
                    "name" => $user->full_name
                ),
            ];
        }

        return $res;
    }

    /**
     * @return JsonResponse
     */
    public function destroy(): JsonResponse
    {
        // activity log
        $std = new Student();
        $activity = activity()
            ->causedBy($std)
            ->performedOn($std)
            ->tap(function(Activity $activity){
                $activity->causer_id = auth('student')->user()->id;
            })
            ->log('logged_out');
        auth()
            ->user()
            ->tokens()
            ->delete();
        return apiResponse([], 'User logged out successfully');
    }
}
