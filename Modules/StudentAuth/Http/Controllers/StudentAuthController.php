<?php

namespace Modules\StudentAuth\Http\Controllers;

use Carbon\Carbon;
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
use Spatie\Activitylog\Models\Activity;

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
            ->where('status', Student::ACTIVE)
            ->first();
        if (!$student) {
            throw ValidationException::withMessages([
                'message' => [
                    'You are not an authorized user to do this action'
                ]
            ]);
        }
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
            $this->addLoginActivityLog($student->id, 'login', 'failed', 'Student Login Failed dut to token expired');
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
            $this->addLoginActivityLog($student->id, 'failed', 'Student login failed as student tried with incorrect password.');
            throw ValidationException::withMessages([
                'password' => ['Password is incorrect.']
            ]);
        }

        $addressRequired = (empty($student->country) ||
            empty($student->country_id) ||
            empty($student->phone) ||
            empty($student->address) ||
            empty($student->city) ||
            (empty($student->state) && strtolower($student->country) == 'india') ||
            empty($student->pin_code)
        ) ? 'Y' : 'N';

        /** Token Expire at 5:30AM IST , UTC 12:00 */
        $token = $student->createToken($student->full_name);
        $tokenModel = $student->tokens->last();

        // Remember Me will be conditional
        /** Token Expire at 5:30AM IST , UTC 12:00 */
        if ($request->input('remember_me')) {
            $tomorrowDate = now()->addDays(30);
            $expirationTime = $tomorrowDate->setTime(23, 59);
            $tokenModel->update(['expires_at' => $expirationTime]);
        } else {
            $tomorrowDate = now();
            $expirationTime = $tomorrowDate->setTime(23, 59);
            $tokenModel->update(['expires_at' => $expirationTime]);
        }
        /*
        this function is used to add activity log for student login in activity_logs table with sucess or failed status
        */

        $this->addLoginActivityLog($student->id, 'success', 'Student logged in successfully.');


        return apiResponse(
            [
                'token' => $token->plainTextToken,
                'addressRequired' => $addressRequired,
                'lms' => $student?->lms_id ? 'Y' : 'N',
                'enrollmentDataRequired' => $student->enrollment_form_filled_at
                    ? 'N'
                    : 'Y',
                'profileImage' =>
                $student?->image ??
                    'https://assignment-portal-uat.s3.ap-south-1.amazonaws.com/system/student/profile/profile.png',
                'userInfo' => [
                    'id' => $student->id,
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
                    'last_name' => '',
                    'email' => auth('student')->user()->email
                ],
                env('LMS_SECRET'),
                'HS256'
            )
        ]);
    }

    private function addLoginActivityLog($studentId, $status, $message)
    {
        Activity::create([
            'log_name' => 'Student Login',
            'event' => $status == 'success' ? 'Student Login Success' : 'Student Login Failed',
            'description' => $message,
            'subject_id' => $studentId,
            'subject_type' => 'Modules\Student\Entities\Student',
            'causer_id' => $studentId,
            'causer_type' => 'Modules\Student\Entities\Student',
            'properties' => json_encode(['status' => $status])
        ]);
    }
}
