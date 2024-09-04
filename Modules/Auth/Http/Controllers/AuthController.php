<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Http\Requests\LoginRequest;
use Spatie\Activitylog\Contracts\Activity;

class AuthController extends Controller
{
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

    /**
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $key = env('APP_PASS_PHRASE'); // random key generated for checking with frontend & backend
        $strg = $request->password;
        $rawText = $this->decrypt($strg, $key);
        $userPassword = $rawText;

        $user = User::query()
            ->where('email', $request->email)
            ->first();

        // if (!$user || !Hash::check($userPassword, $user->password)) {
        //     throw ValidationException::withMessages([
        //         'email' => ['The provided credentials are incorrect.']
        //     ]);
        // }

        // check if user is active or not

        if ($user->status == User::USER_DISABLED) {
            throw ValidationException::withMessages([
                'email' => ['Your account is not active.']
            ]);
        }

        // activity log
        $std = new User();
        $activity = activity()
            ->causedBy($std)
            ->performedOn($std)
            ->tap(function (Activity $activity) use ($user) {
                $activity->causer_id = $user->id;
            })
            ->log('log in');

        if (is_null($user->edmingle_id)) {
            try {
                $loginLms = $this->lmsCurl(1, [
                    'JSONString' =>
                    '{ "username": "subhadeep@lawsikho.in", "password": "9804053550", "persistent_login": true }'
                ]);
                if (isset($loginLms['code']) && $loginLms['code'] == 200) {
                    if (isset($loginLms['user']) && count($loginLms['user']) > 0) {
                        $getUser = $this->lmsCurl(
                            2,
                            ['apikey:' . $loginLms['user']['apikey'], 'ORGID: 792'],
                            $user->email
                        );
                        if (isset($getUser['tutors']) && count($getUser['tutors']) > 0) {
                            $update = User::where('id', $user->id)->update([
                                'edmingle_id' => $getUser['tutors'][0]['user_id']
                            ]);
                        }
                    }
                }
            } catch (Exception $e) {
                if (app()->bound('sentry')) {
                    app('sentry')->captureException($e);
                }
            }
        }
        // UPDATE LAST LOGIN TIME
        $user->update(['last_login' => now()]);

        return $this->apiResponse(
            data: [
                'id' => $user->id,
                'email' => $user->email,
                'title' => $user->title,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'token' => $user->createToken(
                    $user->first_name,
                    rememberMe: $request->remember_me
                )->plainTextToken
            ],
            message: 'User logged in successful'
        );
    }

    private function lmsCurl($type, $data, $params = '')
    {
        $curl = curl_init();
        if ($type == 1) {
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://lawsikho.edmingle.com/nuSource/api/v1/tutor/login',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $data
            ]);
        } else {
            curl_setopt_array($curl, [
                CURLOPT_URL =>
                'https://lawsikho.edmingle.com/nuSource/api/v1/organization/tutors?search=' .
                    $params,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_HTTPHEADER => $data
            ]);
        }
        $response = curl_exec($curl);

        curl_close($curl);
        return json_decode($response, true);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function destroy(Request $request): JsonResponse
    {
        // activity log
        $std = new User();
        $activity = activity()
            ->causedBy($std)
            ->performedOn($std)
            ->tap(function (Activity $activity) {
                $activity->causer_id = auth()->user()->id;
            })
            ->log('log out');
        auth()
            ->user()
            ->tokens()
            ->delete();
        return $this->apiResponse([], 'User logged out successfully');
    }
}
