<?php

namespace Modules\StudentAuth\Http\Controllers;

use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Modules\Student\Entities\Student;
use Modules\StudentAuth\Http\Requests\LoginRequest;

class StudentAuthController extends Controller
{
    /**
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $user = Student::query()
            ->where('email', $request->userName)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            $res = [
                "status" => 0,
                "message" => "Invalid Login Credentials"
            ];
        } else {
            $res = [
                "status" => 1,
                "token" => $user->createToken($user->full_name)->plainTextToken,
                "userInfo" => array(
                    "name" => $user->full_name,
                    "email" => $user->userName
                ),
                "message" => "User logged in successful"
            ];
        }

        return apiResponse($res);
    }

     /**
     * @return JsonResponse
     */
    public function destroy(): JsonResponse
    {
        auth()
            ->user()
            ->tokens()
            ->delete();
        return apiResponse([], 'User logged out successfully');
    }
}
