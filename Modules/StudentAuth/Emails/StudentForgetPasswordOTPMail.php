<?php

namespace Modules\StudentAuth\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Modules\Student\Entities\Student;

class StudentForgetPasswordOTPMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(protected Student $student)
    {
        //
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build(): static
    {
        $otp = Str::random(4);

        $this->student->update(['verification_otp' => $otp]);

        return $this->view('emails.student_frontend.forget_password.otp', [
            'otp' => $otp,
            'student' => $this->student
        ])->subject('Your OTP for Login Verification');
    }
}
