<?php

namespace Modules\StudentAuth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Student\Entities\Student;
use Modules\StudentAuth\Emails\StudentForgetPasswordOTPMail;
use Modules\StudentAuth\Emails\StudentPasswordChange;
use Modules\StudentAuth\Http\Requests\CreateNewPasswordRequest;
use Modules\StudentAuth\Http\Requests\LoginAndPasswordForgetEmailVerificationRequest;
use Modules\StudentAuth\Http\Requests\PasswordForgetOTPVerificationRequest;

class PasswordResetController extends Controller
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

        // Send the otp mail to the student
        Mail::to($student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
            new StudentForgetPasswordOTPMail($student)
        );

        return apiResponse(
            ['token' => $token],
            'OTP sent to your email inbox.'
        );
    }

    /**
     * @param PasswordForgetOTPVerificationRequest $request
     * @return JsonResponse
     */
    public function otpVerification(
        PasswordForgetOTPVerificationRequest $request
    ): JsonResponse {
        $student = Student::query()
            ->where('tmp_verification_token', $request->input('token'))
            ->first();
        if (
            !$student ||
            $student->tmp_verification_token_expire_at->lt(now())
        ) {
            return apiResponse('', 'Token invalid.', 'error', 422);
        }

        if ($student->verification_otp != $request->input('otp')) {
            return apiResponse('', 'Invalid otp.', 'error', 422);
        }

        $token =
            $student->id .
            Str::random(40) .
            Str::substr($student->full_name, 0, 2);

        $student->update([
            'tmp_verification_token' => $token,
            'tmp_verification_token_expire_at' => now()->addMinutes(5)
        ]);

        return apiResponse(['token' => $token], 'OTP verified.');
    }

    /**
     * @param CreateNewPasswordRequest $request
     * @return JsonResponse
     */
    public function createPassword(
        CreateNewPasswordRequest $request
    ): JsonResponse {
        $student = Student::query()
            ->where('tmp_verification_token', $request->input('token'))
            ->first();
        if (
            !$student ||
            $student->tmp_verification_token_expire_at->lt(now())
        ) {
            return apiResponse('', 'Token invalid.', 'error', 422);
        }

        // Decrypt both passwords and confirm that both are same

        $key = env('APP_PASS_PHRASE'); // random key generated for checking with frontend & backend
        $password = app(AuthController::class)->decrypt(
            $request->input('password'),
            $key
        );
        $new_confirm_password = app(AuthController::class)->decrypt(
            $request->input('password_confirmation'),
            $key
        );

        if ($password != $new_confirm_password) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Form Validation failed',
                    'data' => [
                        'errors' => [
                            'password' => [
                                "The password confirmation doesn't match"
                            ]
                        ]
                    ]
                ],
                422
            );
        }

        $student->update([
            'password' => Hash::make($password)
        ]);

        // Send password changed email to student
        $studentName = $student->full_name;
        Mail::to($student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(new StudentPasswordChange($studentName));

        return apiResponse([], 'Password created successfully');
    }
}
