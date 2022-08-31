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

        $key  =  '$dQP59&_as+ZcvQ}'; // random key generated for checking with frontend & backend
        // current password
        $pass = $request->password;
        $rawText = $this->decrypt($pass, $key);
        $password = $rawText;

        $new_confirm_pass = $request->password_confirmation;
        $new_confirm_pass_text = $this->decrypt($new_confirm_pass, $key);
        $new_confirm_password = $new_confirm_pass_text;

        if($password != $new_confirm_password){
            return [
                'status' => 'error',
                'message' => 'Form Validation failed',
                'data' => [
                    'errors' => [
                        'password' => [
                            'The password confirmation doesnot match'
                        ]
                    ]
                ]
            ];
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

    function evpKDF($password, $salt, $keySize = 8, $ivSize = 4, $iterations = 1, $hashAlgorithm = "md5") {
        $targetKeySize = $keySize + $ivSize;
        $derivedBytes = "";
        $numberOfDerivedWords = 0;
        $block = NULL;
        $hasher = hash_init($hashAlgorithm);
        while ($numberOfDerivedWords < $targetKeySize) {
            if ($block != NULL) {
                hash_update($hasher, $block);
            }
            hash_update($hasher, $password);
            hash_update($hasher, $salt);
            $block = hash_final($hasher, TRUE);
            $hasher = hash_init($hashAlgorithm);
            // Iterations
            for ($i = 1; $i < $iterations; $i++) {
                hash_update($hasher, $block);
                $block = hash_final($hasher, TRUE);
                $hasher = hash_init($hashAlgorithm);
            }
            $derivedBytes .= substr($block, 0, min(strlen($block), ($targetKeySize - $numberOfDerivedWords) * 4));
            $numberOfDerivedWords += strlen($block)/4;
        }
        return array(
            "key" => substr($derivedBytes, 0, $keySize * 4),
            "iv"  => substr($derivedBytes, $keySize * 4, $ivSize * 4)
        );
    }

    function decrypt($ciphertext, $password) {
        $ciphertext = base64_decode($ciphertext);
        if (substr($ciphertext, 0, 8) != "Salted__") {
            return false;
        }
        $salt = substr($ciphertext, 8, 8);
        $keyAndIV = $this->evpKDF($password, $salt);
        $decryptPassword = openssl_decrypt(
            substr($ciphertext, 16),
            "aes-256-cbc",
            $keyAndIV["key"],
            OPENSSL_RAW_DATA, // base64 was already decoded
            $keyAndIV["iv"]);
        return $decryptPassword;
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
            'password' => ['required', 'confirmed', Rules\Password::defaults()]
        ]);

        $key  =  '$dQP59&_as+ZcvQ}'; // random key generated for checking with frontend & backend
        // current password
        $current_pass = $request->current_password;
        $rawText = $this->decrypt($current_pass, $key);
        $current_password = $rawText;

        $new_pass = $request->password;
        $new_pass_text = $this->decrypt($new_pass, $key);
        $new_password = $new_pass_text;

        $new_confirm_pass = $request->password_confirmation;
        $new_confirm_pass_text = $this->decrypt($new_confirm_pass, $key);
        $new_confirm_password = $new_confirm_pass_text;

        if($new_password != $new_confirm_password){
            return [
                'status' => 'error',
                'message' => 'Form Validation failed',
                'data' => [
                    'errors' => [
                        'password' => [
                            'The password confirmation doesnot match'
                        ]
                    ]
                ]
            ];
        }

        if (
            \Hash::check($current_password, auth()->user()->password)
        ) {
            if (!\Hash::check($new_password, auth()->user()->password)) {
                $user = User::where('id', auth()->user()->id)->update([
                    'password' => Hash::make($new_password)
                ]);
                $message = 'Password Updated successfully';
            } else {
                $message = 'Password Same as Before';
            }
        } else {
            $message = 'Current Password Doesn\'t match';
        }

        return $this->apiResponse(
            data: [
                'message' => $message
            ]
        );
    }
}
