<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;
use Modules\Auth\Emails\ChangePasswordMail;




class NewPasswordController extends Controller
{
    /**
     * Handle an incoming new password request.
     *
     * @param Request $request
     * @return JsonResponse
     *
     * @throws ValidationException
     */
    public function store(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', Rules\Password::defaults()]
        ]);

        $key = env('APP_PASS_PHRASE'); // random key generated for checking with frontend & backend

        $password = $this->decrypt($request->password, $key);
        $new_confirm_password = $this->decrypt(
            $request->password_confirmation,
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

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise, we will parse the error and return the response.
        $status = Password::reset(
            $request->only(
                'password',
                'password_confirmation',
                'token',
                'email'
            ),
            static function ($user) use ($request, $password) {
                $user
                    ->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60)
                    ])
                    ->save();

                event(new PasswordReset($user));
            }
        );

        return $status == Password::PASSWORD_RESET
            ? $this->apiResponse([], 'Your password has been reset!')
            : throw ValidationException::withMessages([
                'email' => [__($status)]
            ]);
    }

    function decrypt($ciphertext, $password)
    {
        $ciphertext = base64_decode($ciphertext);
        if (substr($ciphertext, 0, 8) != 'Salted__') {
            return false;
        }
        $salt = substr($ciphertext, 8, 8);
        $keyAndIV = $this->evpKDF($password, $salt);
        $decryptPassword = openssl_decrypt(
            substr($ciphertext, 16),
            'aes-256-cbc',
            $keyAndIV['key'],
            OPENSSL_RAW_DATA, // base64 was already decoded
            $keyAndIV['iv']
        );
        return $decryptPassword;
    }

    function evpKDF(
        $password,
        $salt,
        $keySize = 8,
        $ivSize = 4,
        $iterations = 1,
        $hashAlgorithm = 'md5'
    ) {
        $targetKeySize = $keySize + $ivSize;
        $derivedBytes = '';
        $numberOfDerivedWords = 0;
        $block = null;
        $hasher = hash_init($hashAlgorithm);
        while ($numberOfDerivedWords < $targetKeySize) {
            if ($block != null) {
                hash_update($hasher, $block);
            }
            hash_update($hasher, $password);
            hash_update($hasher, $salt);
            $block = hash_final($hasher, true);
            $hasher = hash_init($hashAlgorithm);
            // Iterations
            for ($i = 1; $i < $iterations; $i++) {
                hash_update($hasher, $block);
                $block = hash_final($hasher, true);
                $hasher = hash_init($hashAlgorithm);
            }
            $derivedBytes .= substr(
                $block,
                0,
                min(
                    strlen($block),
                    ($targetKeySize - $numberOfDerivedWords) * 4
                )
            );
            $numberOfDerivedWords += strlen($block) / 4;
        }
        return [
            'key' => substr($derivedBytes, 0, $keySize * 4),
            'iv' => substr($derivedBytes, $keySize * 4, $ivSize * 4)
        ];
    }

    /**
     * Handle an incoming registration request.
     *
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function update_password(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', Rules\Password::defaults()]
        ]);

        $key = env('APP_PASS_PHRASE'); // random key generated for checking with frontend & backend

        $current_password = $this->decrypt($request->current_password, $key);
        $new_password = $this->decrypt($request->password, $key);
        $new_confirm_password = $this->decrypt(
            $request->password_confirmation,
            $key
        );

        if ($new_password != $new_confirm_password) {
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

        if (\Hash::check($current_password, auth()->user()->password)) {
            if (!\Hash::check($new_password, auth()->user()->password)) {
                $user = User::where('id', auth()->user()->id)->update([
                    'password' => Hash::make($new_password)
                ]);
                $message = 'Password Updated successfully';
                $users = User::find(auth()->user()->id);

                 // Send password changed email to student
                 Mail::to($users->email)->send(new ChangePasswordMail($users));
            } else {
                $message = 'Password Same as Before';
                return apiResponse(
                    data: [
                        'message' => $message,
                    ],
                    message: $message,
                    status: 'error',
                    statusCode: 422
                );
            }
        } else {
            $message = 'Current Password Doesn\'t match';
            return apiResponse(
                data: [
                    'message' => $message,
                ],
                message: $message,
                status: 'error',
                statusCode: 422
            );
        }

        return $this->apiResponse(
            data: [
                'message' => $message
            ],
            message: $message,
        );
    }
}
