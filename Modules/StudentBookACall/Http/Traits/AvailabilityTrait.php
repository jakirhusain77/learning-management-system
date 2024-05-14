<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallUserAvailability;

trait AvailabilityTrait
{
    public function createAvailability(Request $request)
    {
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            // Create a new schedule
            $scheduleData = [
                "name" => $request->title,
                "timeZone" => $request->timezone,
                "userId" => $request->meeting_id
            ];
            $scheduleResponse = Http::post($meetingApiBaseUrl . 'schedules?apiKey=' . $apiKey, $scheduleData)->json();
            $scheduleId = $scheduleResponse['schedule']['id'];
            $scheduleUserId = $scheduleResponse['schedule']['userId'];
            $scheduleTitle = $scheduleResponse['schedule']['name'];
            $scheduleTimeZone = $scheduleResponse['schedule']['timeZone'];

            // Create availability using the schedule ID
            $availabilityData = [
                "scheduleId" => $scheduleId,
                "days" => $request->days,
                "startTime" => $request->startTime,
                "endTime" => $request->endTime
            ];
            $availabilityResponse = Http::post($meetingApiBaseUrl . 'availabilities?apiKey=' . $apiKey, $availabilityData);
            $availability = $availabilityResponse->json()['availability'];

            if ($availabilityResponse->successful()) {
                // Save availability details in database
                $saveAvailability = new BookACallUserAvailability;
                $saveAvailability->user_id = $request->user_id;
                $saveAvailability->meeting_id = $scheduleUserId;
                $saveAvailability->schedule_id = $scheduleId;
                $saveAvailability->availability_id = $availability['id'];
                $saveAvailability->schedule_title = $scheduleTitle;
                $saveAvailability->availabilities = $availability;
                $saveAvailability->timezone = $scheduleTimeZone;
                $saveAvailability->save();

                return response()->json([
                    'status' => 'success',
                    'data' => $availability,
                    'message' => 'Availability created successfully'
                ], 200);
            } else {
                return response()->json([
                    'message' => 'An error occurred while adding availability',
                    'status' => 404
                ], 404);
            }
        } catch (\Exception $e) {
            // Handle any exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }

    public function editAvailability(Request $request, $availabilityId)
    {
        $url = env('MEETING_API_BASE_URL') . 'availabilities/' . $availabilityId . '?apiKey=' . env('API_KEY');

        $payload = [
            "days" => $request->days,
            "startTime" => $request->startTime,
            "endTime" => $request->endTime
        ];

        try {
            $response = Http::patch($url, $payload);

            $availability = $response->json()['availability'];
            \Log::info($availability);
            if ($response->successful()) {
                // Update the availability record in the database
                $updatedAvailability = BookACallUserAvailability::where('availability_id', $availabilityId)->first();
                if ($updatedAvailability) {
                    $updatedAvailability->availabilities = $availability;
                    $updatedAvailability->save();

                    return response()->json([
                        'status' => 'success',
                        'data' => $availability,
                        'message' => 'Availability Updated successfully'
                    ], 200);
                } else {
                    return response()->json([
                        'message' => 'Availability not found in the database',
                        'status' => 404
                    ], 404);
                }
            } else {
                return response()->json([
                    'message' => 'Failed to update availability in the third-party API',
                    'status' => $response['status'],
                    'response' => $response['message']
                ], $response['status']);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => 'An error occurred while updating availability'], 500);
        }
    }


    /**
     * get availability of specific User.
     *
     * @return void
     */

    /**
     * get availability of specific User.
     *
     * @return void
     */

    public function availabilityOfUser(Request $request)
    {
        $apiKey = env('API_KEY');
        $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

        $meeting_id = User::where('id', $request->userId)->pluck('meeting_id')->first();

        $availabilityResponse = Http::get($meetingApiBaseUrl . 'availability?apiKey=' . $apiKey . "&userId=" . $meeting_id . "&dateFrom=" . $request->dateFrom . "&dateTo=" . $request->dateTo);
        $availability = $availabilityResponse->json();

        return response()->json([
            "status" => "Sucess",
            "data" => $availability,
            'message' => 'Availability fetched successfully'
        ]);
    }
}
