<?php

namespace Modules\StudentAuth\Http\Controllers;

use Exception;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Student\Entities\Student;
use Modules\StudentAuth\Http\Requests\LoginAndPasswordForgetEmailVerificationRequest;
use Modules\StudentAuth\Http\Requests\LoginPasswordVerificationRequest;

class StudentAuthController extends Controller
{
    /**
     * @param LoginAndPasswordForgetEmailVerificationRequest $request
     * @return JsonResponse
     */
    public function emailVerification(
        LoginAndPasswordForgetEmailVerificationRequest $request
    ): JsonResponse {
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
     * @param LoginPasswordVerificationRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function passwordVerification(
        LoginPasswordVerificationRequest $request
    ): JsonResponse {
        $student = Student::query()
            ->where('tmp_verification_token', $request->input('token'))
            ->first();

        if ($student?->tmp_verification_token_expire_at->lt(now())) {
            return apiResponse('', 'Token invalid.', 'error', 400);
        }

        if (
            !$student ||
            !Hash::check(
                app(AuthController::class)->decrypt(
                    $request->input('password'),
                    env('APP_PASS_PHRASE')
                ),
                $student->password
            )
        ) {
            throw ValidationException::withMessages([
                'password' => ['Password is incorrect.']
            ]);
        }

        vanillaForumAuthentication(
            $student,
            app(AuthController::class)->decrypt(
                $request->input('password'),
                env('APP_PASS_PHRASE')
            )
        );

        $student->update(['last_login' => now()]);

        return apiResponse(
            [
                'token' => $student->createToken($student->full_name)
                    ->plainTextToken,
                'addressRequired' => is_null($student->address) ? 'Y' : 'N',
                'lms' => $student?->lms_id ? 'Y' : 'N',
                'enrollmentDataRequired' => !is_null($student->date_of_birth)
                    ? 'N'
                    : 'Y',
                'profileImage' =>
                    $student?->image ??
                    'https://images.unsplash.com/photo-1534528741775-53994a69daeb?ixlib=rb-1.2.1&ixid=MnwxMjA3fDB8MHxzZWFyY2h8MTl8fHByb2ZpbGV8ZW58MHx8MHx8&auto=format&fit=crop&w=500&q=60',
                'userInfo' => [
                    'name' => $student->full_name,
                    'email' => $student->email,
                    'phone' => $student->phone
                ]
            ],
            'Password verified.'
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

    /**
     * @return JsonResponse
     */
    public function lms(): JsonResponse
    {
        $issuedAt = time();
        $expire = $issuedAt + 36000; //Plus 2 minutes of issuing the token

        return response()->json([
            'token' => JWT::encode(
                [
                    'iss' => 'LMS Law Sikho',
                    'iat' => $issuedAt,
                    'exp' => $expire,
                    'first_name' => auth('student')->user()?->full_name,
                    'last_name' => auth('student')->user()?->full_name,
                    'email' => auth('student')->user()->email
                ],
                env('LMS_SECRET'),
                'HS256'
            )
        ]);
    }
}
