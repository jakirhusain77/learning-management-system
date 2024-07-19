<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use GrahamCampbell\ResultType\Success;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Transformers\InstructorResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel;
use Modules\StudentBookACall\Emails\UserResendRegister;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\StudentBookACall\Http\Traits\InstructorTrait;
use Modules\StudentBookACall\Repositories\Interfaces\InstructorRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\TeamInstructorRepositoryInterface;
use Modules\StudentBookACall\Transformers\MemberListResource;

class InstructorController extends Controller
{
    use InstructorTrait;

    public function __construct(
        protected InstructorRepositoryInterface $instructorRepository,
        protected TeamInstructorRepositoryInterface $teamInstructorRepository,

        protected Excel $excel
    ) {
    }
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $rows = $request->has('rows') ? (int) $request->input('rows') : 15;

        $instructors = $this->instructorRepository->allWithSearch(
            ['*'],
            ['meetings'],
            $rows
        );

        return InstructorResource::collection($instructors)->additional([
            'meta' => [
                'todaysCalls' => $this->instructorRepository->todayCalls(),
                'upcomingCalls' => $this->instructorRepository->upcomingMeetingsCallsCount(),
                'passedCalls' => $this->instructorRepository->passedCallsCount(),
                'totalCalls' => $this->instructorRepository->totalCallsCount(),
                'missedCalls' => $this->instructorRepository->missedCallsCount(),
                'cancelledCalls' =>  $this->instructorRepository->cancelledCallsCount(),
                'total_instructor' => $this->instructorRepository->totalInstructors(),
                'total_active_instructor' => $this->instructorRepository->totalActiveInstructors(),
                'total_deactive_instructor' => $this->instructorRepository->totalDeactiveInstructors(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);

    }


      /**
     * Display a listing of the team members according to the team.
     * @return Renderable
     */
    public function TeamIndex(Request $request): AnonymousResourceCollection
    {

        $rows = $request->has('rows') ? (int) $request->input('rows') : 15;

        // Eager load instructors with their relationships
        $instructors = $this->teamInstructorRepository->allWithSearch(
            ['*'],
            ['meetings'],
            $rows
        );

        return InstructorResource::collection($instructors)->additional([
            'meta' => [
                'todaysCalls' => $this->teamInstructorRepository->todayCalls(),
                'upcomingCalls' => $this->teamInstructorRepository->upcomingMeetingsCallsCount(),
                'passedCalls' => $this->teamInstructorRepository->passedCallsCount(),
                'totalCalls' => $this->teamInstructorRepository->totalCallsCount(),
                'missedCalls' => $this->teamInstructorRepository->missedCallsCount(),
                'cancelledCalls' =>  $this->teamInstructorRepository->cancelledCallsCount(),
                'total_instructor' => $this->teamInstructorRepository->totalInstructors(),
                'total_active_instructor' => $this->teamInstructorRepository->totalActiveInstructors(),
                'total_deactive_instructor' => $this->teamInstructorRepository->totalDeactiveInstructors(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);

    }


    public function memberList(Request $request)
    {
        $rows = $request->has('rows') ? (int) $request->input('rows') : 200;

        $instructors = $this->instructorRepository->allWithSearch(
            ['*'],
            ['meetings'],
            $rows
        );

        $data = MemberListResource::collection($instructors);
        return response()->json([
            'status'=>'success',
            'data'=>$data,
            'memeber'=>"Member Fetched Successfully"
        ],201);

    }

    /**
     * function to store Instructor Review
     */

    public function storeInstructorReview(Request $request, $instructorId)
    {
        try {
            $instructor_id = $instructorId;
            $meeting = BookACallMeeting::where('instructor_id', $instructor_id)->where('meeting_id', $request->meeting_id)->update([
                'instructor_comment' => $request->review
            ]);
            if ($meeting) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Feedback Submitted Successfully'
                ], 200);
            } else {
                throw new \Exception('Failed to add review', 500);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }
    }

    public function resendRegisterEmail($userId)
    {
        // Attempt to find the user by ID
        $user = User::find($userId);

        // Check if the user exists
        if (!$user) {
            return response()->json([
                "status" => "Error",
                "message" => "User not found."
            ], 404);
        }

        $baseApiUrl = env('MEETING_API_BASE_URL');

        // Build the full API endpoint URL with query parameters
        $apiEndpoint = "{$baseApiUrl}resend-user/{$user->meeting_id}";

        try {
            // Send the GET request to the external API
            $response = Http::get($apiEndpoint);

            // Check if the API response is successful
            if ($response->failed()) {
                return response()->json([
                    "status" => "Error",
                    "message" => "Failed to retrieve data from the external API."
                ], $response->status());
            }

            // Decode the response data
            $responseData = $response->json();

            // // Construct the URL with the email token
            // $url = 'https://scheduling-app-development.lawsikho.dev/create-account?token=' . $responseData['email_token'];

            // // Attempt to send the email
            // Mail::to($user->email)->send(new UserResendRegister($responseData, $url));

            return response()->json([
                "status" => "Success",
                "message" => "Email sent successfully to the user's email address."
            ]);

        } catch (\Exception $e) {
            // Handle any exceptions that occur
            return response()->json([
                "status" => "Error",
                "message" => "An error occurred: " . $e->getMessage()
            ], 500);
        }
    }

}
