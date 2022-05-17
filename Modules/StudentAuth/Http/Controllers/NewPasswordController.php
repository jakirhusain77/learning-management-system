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
use Modules\Student\Entities\Student;

class NewPasswordController extends Controller
{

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
    public function store(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()]
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise, we will parse the error and return the response.
        $status = $this->broker()->reset(
            $request->only(
                'password',
                'password_confirmation',
                'token',
                'email'
            ),
            static function ($user) use ($request) {
                $user
                    ->forceFill([
                        'password' => Hash::make($request->password),
                        'remember_token' => Str::random(60)
                    ])
                    ->save();

                event(new PasswordReset($user));
            }
        );

        return $status == Password::PASSWORD_RESET
            ? [
                "status" => 1,
                "message" => "Your password has been reset!"
            ] 
            : [
                "status" => 1,
                "message" => "Email Not Found!"
            ];
    }

    /**
     * Handle an incoming registration request.
     *
     * @param Request $request
     *
     * @return mixed
     */
    public function update_password(Request $request): mixed
    {
        $request->validate([
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()]
        ]);

        if (
            \Hash::check($request->current_password, auth()->user()->password)
        ) {
            if (!\Hash::check($request->password, auth()->user()->password)) {
                $user = Student::where('id', auth()->user()->id)->update([
                    'password' => Hash::make($request->password)
                ]);
                $message = 'Password Updated successfully';
            } else {
                $message = 'Password Same as Before';
            }
        } else {
            $message = 'Current Password Doesn\'t match';
        }

        return [
            "status" => 1,
            "message" => $message
        ];
    }
}
