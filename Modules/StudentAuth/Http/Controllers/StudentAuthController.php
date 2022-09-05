<?php

namespace Modules\StudentAuth\Http\Controllers;

use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Student\Entities\Student;
use Modules\StudentAuth\Http\Requests\LoginEmailVerificationRequest;

class StudentAuthController extends Controller
{
    public function emailVerification(LoginEmailVerificationRequest $request)
    {
        $student = Student::query()
            ->where('email', $request->input('email'))
            ->first();
        $token =
            $student->id .
            Str::random(40) .
            Str::substr($student->full_name, 0, 2);

        $student->update([
            'tmp_verification_token' => $token,
            'tmp_verification_token_expire_at' => now()->addMinutes(5)
        ]);

        return apiResponse(['token' => $token], 'Email verified.');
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
