<?php

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\Forum\Http\Controllers\ForumController;
use Modules\Student\Entities\Student;

if (!function_exists('vanillaForumAuthentication')) {
    /**
     * @param Student $student
     * @param $studentDecryptedPassword
     * @return void
     * @throws Exception
     */
    function vanillaForumAuthentication(
        Student $student,
        $studentDecryptedPassword
    ): void {
        if (!is_null($student->forum_id)) {
            if (
                !is_null($student->forum_pass) &&
                !is_null($student->forum_token_time) &&
                now()->gt(
                    Carbon::make($student->forum_token_time)?->addDays(28)
                )
            ) {
                $createAccessToken = app(ForumController::class)->accessToken(
                    $student->email,
                    $student->forum_pass
                );
                if ($createAccessToken) {
                    $student->update([
                        'forum_access_token' =>
                            $createAccessToken['access_token'],
                        'forum_token_time' => now()
                    ]);
                }
            }

            if (
                !is_null($student->forum_pass) &&
                is_null($student->forum_token_time) &&
                is_null($student->forum_access_token)
            ) {
                $createAccessToken = app(ForumController::class)->accessToken(
                    $student->email,
                    $student->forum_pass
                );
                if ($createAccessToken) {
                    $student->update([
                        'forum_access_token' =>
                            $createAccessToken['access_token'],
                        'forum_token_time' => now()
                    ]);
                }
            }
        }

        if (is_null($student->forum_id)) {
            $admin = User::query()
                ->where('email', 'admin@ipleaders.in')
                ->first();

            if (
                !is_null($admin) &&
                !is_null($admin->forum_text) &&
                !is_null($admin->forum_token_time) &&
                now()->gt(Carbon::make($admin->forum_token_time)?->addDays(28))
            ) {
                $createAccessToken = app(ForumController::class)->accessToken(
                    env('VANILLA_ADMIN_USERNAME'),
                    env('VANILLA_ADMIN_PASSWORD')
                );
                if ($createAccessToken) {
                    $admin->update([
                        'forum_text' => $createAccessToken['access_token'],
                        'forum_token_time' => now()
                    ]);
                }
            }

            if (
                (!is_null($admin) && is_null($admin->forum_text)) ||
                is_null($admin->forum_token_time)
            ) {
                $createAccessToken = app(ForumController::class)->accessToken(
                    env('VANILLA_ADMIN_USERNAME'),
                    env('VANILLA_ADMIN_PASSWORD')
                );
                if ($createAccessToken) {
                    $admin->update([
                        'forum_text' => $createAccessToken['access_token'],
                        'forum_token_time' => now()
                    ]);
                }
            }

            if (!is_null($student->forum_pass)) {
                $createStudentAccessTokenRequest = app(
                    ForumController::class
                )->accessTokenRaw($student->email, $student->forum_pass);

                // if the createStudentAccessTokenRequest status is 200
                if ($createStudentAccessTokenRequest->status() === 200) {
                    $studentAccessToken = $createStudentAccessTokenRequest->json()[
                        'access_token'
                    ];

                    // getMe request
                    $getMe = app(ForumController::class)->getMe(
                        $studentAccessToken
                    );

                    $student->update([
                        'forum_access_token' => $studentAccessToken,
                        'forum_id' => $getMe['userID'],
                        'forum_token_time' => now()
                    ]);
                }
            } else {
                $createVanillaForumUser = app(
                    ForumController::class
                )->createUser(
                    $student->email,
                    $studentDecryptedPassword,
                    $student->full_name . $student->id,
                    $admin->forum_text
                );

                if (isset($createVanillaForumUser['userID'])) {
                    $student->update([
                        'forum_id' => $createVanillaForumUser['userID']
                    ]);

                    if (
                        $student->fresh()->forum_id ==
                        $createVanillaForumUser['userID']
                    ) {
                        $createStudentAccessToken = app(
                            ForumController::class
                        )->accessToken(
                            $student->email,
                            $studentDecryptedPassword
                        );

                        if ($createStudentAccessToken) {
                            $student->update([
                                'forum_access_token' =>
                                    $createStudentAccessToken['access_token'],
                                'forum_pass' => $studentDecryptedPassword,
                                'forum_token_time' => now()
                            ]);
                        }
                    }
                }
            }
        }
    }
}
