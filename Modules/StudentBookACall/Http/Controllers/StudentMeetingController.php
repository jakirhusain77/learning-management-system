<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Http\Traits\StudentMeetingTrait;
use Modules\StudentBookACall\Repositories\Interfaces\StudentMeetingRepositoryInterface;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Jobs\StudentFeedBackJob;
use Modules\Course\Entities\CourseInstructorMapping;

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
            // If the student does not exist, dispatch the feedback job
            StudentFeedBackJob::dispatch($studentEmail);
        } else {
            // Check if the student is active
            if ($studentExist->status != Student::ACTIVE) {
                throw ValidationException::withMessages([
                    'message' => ['This Student is not Active for logging in!']
                ]);
            }

            // Generate a new token (only if needed)
            $token = $studentExist->tmp_verification_token;

            // Check if the token needs to be updated (if it has expired)
            if (
                is_null($studentExist->tmp_verification_token) ||
                $studentExist->tmp_verification_token_expire_at->lt(now())
            ) {
                // If the token is missing or expired, generate a new one
                $token = $studentExist->id . Str::random(40) . Str::substr($studentExist->full_name, 0, 2);

                // Update both token and expiration date
                $studentExist->update([
                    'tmp_verification_token' => $token,
                    'tmp_verification_token_expire_at' => now()->addYear()
                ]);
            } else {
                // Only update the expiration date if the token is still valid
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

    /**
     * Remove MeetingId
     */

    public function removeMeetingId(Request $request, $meetingId)
    {
        try {
            // Find the user with the given meeting_id
            $user = User::where('meeting_id', $meetingId)->firstOrFail();

            DB::beginTransaction();

            // Update user meeting details
            $user->update([
                'meeting_id' => null,
                'meeting_status' => null
            ]);

            // Soft delete course instructor mappings
            CourseInstructorMapping::where('instructor_id', $user->id)
                ->update(['deleted_at' => now()]);

            // Soft delete associated user email
            $userEmail = UserEmail::where('user_id', $user->id)->first();
            if ($userEmail) {
                $userEmail->delete();
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Meeting ID and associated data removed successfully'
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found'
            ], 404);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove meeting ID'
            ], 500);
        }
    }
}
