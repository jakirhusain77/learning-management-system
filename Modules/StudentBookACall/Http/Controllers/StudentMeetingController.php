<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Http\Traits\StudentMeetingTrait;
use Modules\StudentBookACall\Repositories\Interfaces\StudentMeetingRepositoryInterface;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class StudentMeetingController extends Controller
{
    use StudentMeetingTrait;

    public function __construct(
        protected StudentMeetingRepositoryInterface $studentMeetingRepository,
    ) {}


    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function feedBackFromEmail(Student $student)
    {
        if ($student->status != Student::ACTIVE) {
            throw ValidationException::withMessages([
                'message' => ['This Student is not Active for logging in!']
            ]);
        }


        $token =
            $student->id .
            Str::random(40) .
            Str::substr($student->full_name, 0, 2);

        $student->update([
            'tmp_verification_token' => $token,
            'tmp_verification_token_expire_at' => now()->addMinutes(5)
        ]);

        return response()->json(['status' => 'success', 'token' => $token, 'student_id' => $student->id, 'student_email' => $student->email]);
    }
}
