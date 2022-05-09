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
            ->where('email', $request->email)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.']
            ]);
        }

        return apiResponse(
            data: [
                'email' => $user->email,
                'full_name' => $user->full_name,
                'token' => $user->createToken($user->full_name)->plainTextToken
            ],
            message: 'User logged in successful'
        );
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
