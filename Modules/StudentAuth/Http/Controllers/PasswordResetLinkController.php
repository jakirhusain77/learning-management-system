<?php

namespace Modules\StudentAuth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Student\Entities\Student;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\StudentAuth\Emails\ForgetPasswordMail;

class PasswordResetLinkController extends Controller
{

    private StudentRepositoryInterface $studentRepo;

    public function __construct(StudentRepositoryInterface $studentRepo)
    {
        $this->studentRepo = $studentRepo;
    }

    /**
     * Get the broker to be used during password reset.
     *
     * @return PasswordBroker
     */
    protected function broker()
    {
        return Password::broker('students');
    }


    /**
     * Handle an incoming password reset link request.
     *
     * @param Request $request
     * @return JsonResponse
     *
     * @throws ValidationException
     */
    public function store(Request $request)
    {
        // $request->validate([
        //     'email' => ['required', 'email'],
        // ]);      
        // return $request['email'];

        $input = json_decode(file_get_contents('php://input'), true);

        // return $input;

        $student = $this->studentRepo->find('email',$input['email']);

        if(!$student){
            return [
                "status" => 1,
                "message" => "Email does not match!"
            ];
        }
        
        $password = Str::random(8);
        $hash_password = Hash::make($password);

        $this->studentRepo->update($student['id'],['password' => $hash_password]);

        $data = [
            'user_name' => $student['email'],
            'password' => $password
        ];
        // return ($student['password']);

        $mail = Mail::to($student['email'])->cc(env('ADMIN_EMAIL_ID'))->queue(new ForgetPasswordMail(data: $data));
        return [
            "status" => 1,
            "message" => ''
        ];


        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        // $status =  $this->broker()->sendResetLink(
        //     $request->only('email')
        // );

        // return $status == Password::RESET_LINK_SENT
        //     ? [
        //         "status" => 1,
        //         "message" => "We have emailed your password reset link!"
        //     ]
        //     : [
        //         "status" => 1,
        //         "message" => "Email Not Found!"
        //     ];
    }
}
