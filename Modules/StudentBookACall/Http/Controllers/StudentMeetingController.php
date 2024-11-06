<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Request;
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
    public function feedBackFromEmail($studentEmail)
    {
        $studentEmail = Student::where('email', $studentEmail)->first();

        // if (!$studentEmail) {
        //     CheckStudentInSA::dispatchSync($data);
        // }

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
            'tmp_verification_token_expire_at' => now()->addMinutes(5)
        ]);

        return response()->json(['status' => 'success', 'token' => $token, 'student_id' => $studentEmail->id, 'student_email' => $studentEmail->email]);
    }


    /**
     * Function For NoShow Store
     * @param \Illuminate\Http\Request $request
     * @param mixed $bookingId
     * @return mixed
     */
    public function addMeetingRating(Request $request, $meeting_id)
    {
        try {
            // Prepare the payload directly from the request data
            $payload = $request->only('rating'); // Extract 'rating' without validation

            // Construct the API endpoint URL
            $bookACallApiEndPoint = env('BOOK_A_CALL_API') . "meeting/add-rating/{$meeting_id}";

            // Send the POST request to the third-party API
            $bookACallResponse = Http::post($bookACallApiEndPoint, $payload);

            // Check if the response is successful
            if (!$bookACallResponse->successful()) {
                \Log::error('Failed to add rating to meeting', [
                    'meeting_id' => $meeting_id,
                    'payload' => $payload,
                    'response' => $bookACallResponse->body(),
                ]);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to add rating to meeting',
                ], 500);
            }

            // Return the third-party API's response JSON if successful
            return response()->json([
                'status' => 'success',
                'message' => 'Rating added successfully',
                'data' => $bookACallResponse->json(),
            ], 200);
        } catch (\Exception $e) {
            // Log detailed error message with context
            \Log::error('Exception when adding rating to meeting', [
                'meeting_id' => $meeting_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while adding the rating. Please try again later.',
            ], 500);
        }
    }
}
