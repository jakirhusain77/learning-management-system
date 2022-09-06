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
use Mail;
use Modules\Student\Entities\Student;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class NewPasswordController extends Controller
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
     * @return mixed
     */
    public function change_password(Request $request): mixed
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $student = $this->studentRepo->findById(auth()->user()->id);

        $key  =  '$dQP59&_as+ZcvQ}'; // random key generated for checking with frontend & backend
        // current password
        $pass = $request->password;
        $rawText = $this->decrypt($pass, $key);
        $password = $rawText;

        $new_confirm_pass = $request->confirm_password;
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
        
        $hash_password = Hash::make($password);

        $this->studentRepo->update($student['id'],['password' => $hash_password]);

        $data = [
            'user_name' => $student['email'],
            'password' => $input['password']
        ];

        return [
            "status" => 1,
            'data' => $data,
            "message" => "'Password Updated successfully'"
        ];
    }
}
