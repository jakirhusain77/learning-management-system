<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Http\Traits\StudentMeetingTrait;
use Modules\StudentBookACall\Repositories\Interfaces\StudentMeetingRepositoryInterface;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Jobs\StudentFeedBackJob;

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
    public function feedBackFromEmail($studentEmail)
    {
        $studentEmail = Student::where('email', $studentEmail)->first();

        if (!$studentEmail) {
            StudentFeedBackJob::dispatchSync($studentEmail);
        } else {
            if ($studentEmail->status != Student::ACTIVE) {
                throw ValidationException::withMessages([
                    'message' => ['This Student is not Active for logging in!']
                ]);
            }


            $token =
                $studentEmail->id .
                Str::random(40) .
                Str::substr($studentEmail->full_name, 0, 2);

            $studentEmail->update([
                'tmp_verification_token' => $token,
                'tmp_verification_token_expire_at' => now()->addYear()
            ]);

            return response()->json(['status' => 'success', 'token' => $token, 'student_id' => $studentEmail->id, 'student_email' => $studentEmail->email, 'channel' => 1]);
        }
    }


    /**
     * Function For NoShow Store
     * @param \Illuminate\Http\Request $request
     * @param mixed $bookingId
     * @return mixed
     */
    public function addMeetingRating(Request $request, $meeting_id)
    {
        // Extract 'rating' from the incoming JSON payload
        $payload = $request->rating; // Use the correct syntax for accessing request data

        // Construct the API endpoint URL
        $bookACallApiEndPoint = env('BOOK_A_CALL_API') . "meeting/add-rating/{$meeting_id}";

        // Send the PUT request to the third-party API
        $bookACallResponse = Http::put($bookACallApiEndPoint, ['rating' => $payload]);

        // Check if the response is successful
        if (!$bookACallResponse->successful()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add rating to meeting',
            ], 500);
        }

        // Return the third-party API's response JSON if successful
        return $bookACallResponse;
    }
}
