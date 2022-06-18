<?php

use App\Models\User;
use Modules\Forum\Http\Controllers\ForumController;
use Modules\Student\Entities\Student;

if (!function_exists('vanilla_authenticate')) {
    /**
     * @param $userId
     * @param $password
     * @param $fullName
     * @return mixed
     */
    function vanilla_authenticate($userId,$password,$fullName): mixed {

        $student = Student::query()
                ->where('email', $userId)
                ->first();

        if ($student->forum_pass &&  round((time() - strtotime($student->forum_token_time)) / (60 * 60 * 24)) > 28) {
            $getToken = app(ForumController::class)->accessToken($userId,$student->forum_pass);
            if ($getToken) {
                $studentModel = Student::find($student->id);
                $studentModel->forum_access_token = $getToken['access_token'];
                $studentModel->forum_token_time = date('Y-m-d H:i:s');
                $studentModel->save();

                if ($studentModel->forum_access_token == $getToken['access_token']) {
                    return $getToken['access_token'];
                } else {
                    return false;
                }
            }
            return false;

        } elseif ($student->forum_access_token &&  round((time() - strtotime($student->forum_token_time)) / (60 * 60 * 24)) < 28) {
            return $student->forum_access_token;
        } else {
            $forumToken = $createUser = null;
            $user = User::query()
                    ->where('email','admin@ipleaders.in')
                    ->first();
            if (isset($user->forum_text) &&  round((time() - strtotime($user->forum_token_time)) / (60 * 60 * 24)) > 28) {
                $getToken = app(ForumController::class)->accessToken(env('VANILLA_ADMIN_USERNAME'),env('VANILLA_ADMIN_PASSWORD'));
                if ($getToken) {
                    $userModel = User::find($user->id);
                    $userModel->forum_text = $getToken['access_token'];
                    $userModel->forum_token_time = date('Y-m-d H:i:s');
                    $userModel->save();

                    $forumToken = $getToken['access_token'];
                }
            }

            if ($student->forum_pass == '') {
                $passIs = $password;                
                $studentModel = Student::find($student->id);
                $studentModel->forum_pass = $password;
                $studentModel->save();
            } else {
                $passIs = $student->forum_pass;
            }

            $checkUser = app(ForumController::class)->getUserByName($fullName,$forumToken);
            /**need discussion with Subhadeep */
            $addStuIdToName = $fullName . $student->id;
            $createUser = app(ForumController::class)->createUser($userId, $passIs, $addStuIdToName, $forumToken);

            if($createUser){
                $student_model = Student::find($student->id);
                $student_model->forum_id = $createUser['userID'];
                $student_model->save();

                if($student_model->forum_id == $createUser['userID']){
                    $getToken = app(ForumController::class)->accessToken($userId,$passIs);
                    if ($getToken) {
                        $studentModel = Student::find($student->id);
                        $studentModel->forum_access_token = $getToken['access_token'];
                        $studentModel->forum_token_time = date('Y-m-d H:i:s');
                        $studentModel->save();

                        if ($studentModel->forum_access_token == $getToken['access_token']) {
                            return $getToken['access_token'];
                        } else {
                            return false;
                        }
                    }
                }

            }
            return false;

        }

    }
}
