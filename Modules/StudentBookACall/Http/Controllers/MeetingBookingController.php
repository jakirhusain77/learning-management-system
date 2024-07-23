<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Http\Traits\MeetingBookingTrait;
use Modules\StudentBookACall\Repositories\Interfaces\MeetingRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\PersonalMeetingRepositoryInterface;

class MeetingBookingController extends Controller
{
    use MeetingBookingTrait;


    public function __construct(
        protected MeetingRepositoryInterface $meetingRepository,
        protected PersonalMeetingRepositoryInterface $personalRepository,

    ) {
    }

    public function personalMeetingsSlots(Request $request)
    {
        try {
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            $response = Http::get(
                $meetingApiBaseUrl .
                    'personal-meeting/slots?&eventId=' . $request->eventId .
                    '&startDate=' .  $request->startDate .
                    '&endDate=' . $request->endDate .
                    '&userId=' .  Auth::user()->meeting_id .
                    '&timeZone=' .  $request->timeZone

                );

            if ($response->successful()) {
                $responseData = $response->json();

                // Check if slots are available
                if (!isset($responseData['slots']) || empty($responseData['slots'])) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'No slots found'
                    ], 200);
                }

                // Return slots data
                return response()->json([
                    'status' => 'success',
                    'slots' => $responseData['slots'],
                    'message' => 'Slots fetched successfully'
                ], 200);
            } else {
                \Log::error('Failed to fetch slots: ' . $response->status());
                return response()->json(['error' => 'Failed to fetch slots'], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }
}
