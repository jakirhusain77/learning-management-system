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
        $studentExist = Student::where('email', $studentEmail)->first();

        if (!$studentExist) {
            StudentFeedBackJob::dispatchSync($studentEmail);
        } else {
            if ($studentExist->status != Student::ACTIVE) {
                throw ValidationException::withMessages([
                    'message' => ['This Student is not Active for logging in!']
                ]);
            }

            // Generate the token
            $token = $studentExist->id . Str::random(40) . Str::substr($studentExist->full_name, 0, 2);

            // Check if 'tmp_verification_token' already has a value
            if (
                is_null($studentExist->tmp_verification_token) ||
                $studentExist?->tmp_verification_token_expire_at->lt(now())
            ) {

                $studentExist->update([
                    'tmp_verification_token' => $token,
                    'tmp_verification_token_expire_at' => now()->addYear()
                ]);
            } else {
                // Only update 'tmp_verification_token_expire_at' if the token is present and not expired
                $studentExist->update([
                    'tmp_verification_token_expire_at' => now()->addYear()
                ]);
            }

            return response()->json([
                'status' => 'success',
                'token' => $token,
                'student_id' => $studentExist->id,
                'student_email' => $studentExist->email,
                'channel' => 1
            ]);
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
