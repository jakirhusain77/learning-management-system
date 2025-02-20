<?php

namespace Modules\StudentAuth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Student\Entities\Student;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\StudentAuth\Http\Requests\ChangePasswordRequest;
use Modules\StudentAuth\Emails\StudentPasswordChange;
use Modules\StudentAuth\Emails\StudentChangePasswordMail;
use Illuminate\Support\Facades\Mail;
use Modules\Student\Http\Traits\StudentTrait;

class NewPasswordController extends Controller
{
    use StudentTrait;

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
     * Handle an incoming new password request.
     *
     * @param Request $request
     * @return JsonResponse
     *
     * @throws ValidationException
     */
    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'password' => ['required', 'confirmed']
    //     ]);

    //     // Here we will attempt to reset the user's password. If it is successful we
    //     // will update the password on an actual user model and persist it to the
    //     // database. Otherwise, we will parse the error and return the response.
    //     $status = $this->broker()->reset(
    //         $request->only(
    //             'password',
    //             'password_confirmation',
    //             'token',
    //             'email'
    //         ),
    //         static function ($user) use ($request) {
    //             $user
    //                 ->forceFill([
    //                     'password' => Hash::make($request->password),
    //                     'remember_token' => Str::random(60)
    //                 ])
    //                 ->save();

    //             event(new PasswordReset($user));
    //         }
    //     );

    //     return $status == Password::PASSWORD_RESET
    //         ? [
    //             "status" => 1,
    //             "message" => "Your password has been reset!"
    //         ]
    //         : [
    //             "status" => 1,
    //             "message" => "Email Not Found!"
    //         ];
    // }

    /**
     * Handle an incoming registration request.
     *
     * @param Request $request
     *
     * @return mixed
     */
    public function update_password(Request $request): mixed
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $student = $this->studentRepo->findById(auth()->user()->id);

        $hash_password = Hash::make($input['password']);

        $this->studentRepo->update($student['id'],['password' => $hash_password]);

        $data = [
            'user_name' => $student['email'],
            'password' => $input['password']
        ];

        // send mail to student for password changed
        $studentName = $student['full_name'];
        Mail::to($student['email'])->cc(env('ADMIN_EMAIL_ID'))->send(new StudentChangePasswordMail($studentName));


        return [
            "status" => 1,
            'data' => $data,
            "message" => "'Password Updated successfully'"
        ];

        // if (
        //     \Hash::check($input->current_password, auth()->user()->password)
        // ) {
        //     if (!\Hash::check($request->password, auth()->user()->password)) {
        //         $user = Student::where('id', auth()->user()->id)->update([
        //             'password' => Hash::make($request->password)
        //         ]);
        //         $message = 'Password Updated successfully';
        //     } else {
        //         $message = 'Password Same as Before';
        //     }
        // } else {
        //     $message = 'Current Password Doesn\'t match';
        // }

        // return [
        //     "status" => 1,
        //     "message" => $message
        // ];
    }

    /**
     * Handle an incoming registration request.
     *
     * @param Request $request
     *
     * @return mixed
     */
    public function change_password(ChangePasswordRequest $request): mixed
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $student = $this->studentRepo->findById(auth()->user()->id);

        if(app(AuthController::class)->decrypt($input['password'],env('APP_PASS_PHRASE')) != app(AuthController::class)->decrypt($input['confirm_password'],env('APP_PASS_PHRASE')))
        {
            return response([
                'status' => 'error',
                'message' => 'Password change unsuccessful! Please try again',
            ], 422);
        }

        $hash_password = Hash::make(app(AuthController::class)->decrypt($input['password'],env('APP_PASS_PHRASE')));

        $this->studentRepo->update($student['id'],['password' => $hash_password]);
        $studentName = $student['full_name'];
        
        Mail::to($student['email'])->cc(env('ADMIN_EMAIL_ID'))->send(new StudentChangePasswordMail($studentName));
        $this->triggerEventForPasswordChange($student, 'Password.Change');


        return [
            "status" => 'success',
            "message" => "'Password Updated successfully'"
        ];
    }
}
