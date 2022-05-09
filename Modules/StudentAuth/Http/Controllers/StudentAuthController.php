<?php

namespace Modules\StudentAuth\Http\Controllers;

use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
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

        return $this->apiResponse(
            data: [
                'email' => $user->email,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'token' => $user->createToken($user->first_name)->plainTextToken
            ],
            message: 'User logged in successful'
        );
    }
}
