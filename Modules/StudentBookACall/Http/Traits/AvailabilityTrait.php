<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallUserAvailability;
use Modules\StudentBookACall\Entities\BookACallUserEvent;

trait AvailabilityTrait
{
    public function getUserAvailability(Request $request, $userId)
    {
     try {
            $meetingId = User::where('id',$userId)->value('meeting_id');

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with query parameters

            $apiEndpoint = "{$baseApiUrl}availability/$meetingId";

            \Log::info("Requesting URL: " . $apiEndpoint);

            // Send the GET request
            $response = Http::get($apiEndpoint);


            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();
                return response()->json($responseData, 200);

            } else {
                \Log::error("Failed to fetch data: " . $response->body());
                return response()->json(['message' => 'Failed to fetch data.'], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error("Error fetching data: " . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function calculateAvailabilityRangeForCursor($rows, $userId)
    {
        $totalRecordsCount = BookACallUserAvailability::where('user_id', $userId)
            ->where('schedule_deleted', BookACallUserAvailability::SCHEDULE_ACTIVATED)
            ->count();

        return [
            'total' => $totalRecordsCount,
        ];
    }



    // Comment By Rajdeep
    // public function createAvailability_backup(Request $request)
    // {
    //     try {
    //         $apiKey = env('API_KEY');
    //         $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

    //         $meetingId = User::where('id', $request->user_id)->value('meeting_id');

//  return response()->json([
//                 'status' => 'success',
//                 'data' => [
//                     'userId' => 3,
//                     'organizationId' => 1,
//                     'title' => 'Rajdeep New Availibility',
//                     'timeZone' => 'Asia/Kolkata',
//                     'isDefault' => 0,
//                     'updated_at' => now()->toISOString(),
//                     'created_at' => now()->toISOString()
//                 ],
//                 'message' => 'Availability created successfully'
//             ], 200);

    //           return response()->json([
    //             'status' => 'success',
    //             'data' => [
    //                 'userId' => 3,
    //                 'organizationId' =>1,
    //                 'title' => 'Rajdeep New Availibility',
    //                 'timeZone' => 'Asia/Kolkata',
    //                 'isDefault' => 0,
    //                 'updated_at' => now()->toISOString(),
    //                 'created_at' => now()->toISOString()
    //             ],
    //             'message' => 'Availability created successfully'
    //         ], 200);


    //         // Create a new schedule
    //         $scheduleData = [
    //             "name" => $request->title,
    //             "timeZone" => $request->timezone,
    //             "userId" => $meetingId
    //         ];
    //         $scheduleResponse = Http::post($meetingApiBaseUrl . 'schedules?apiKey=' . $apiKey, $scheduleData)->json();

    //         $removeAvaialability = null;
    //         foreach($scheduleResponse['schedule']['availability'] as $availability){
    //             $removeAvaialability = Http::delete($meetingApiBaseUrl . 'availabilities/'. $availability['id'] .'?apiKey=' . $apiKey);
    //         }

    //         if($removeAvaialability->successful()){
    //             $scheduleId = $scheduleResponse['schedule']['id'];
    //             $scheduleUserId = $scheduleResponse['schedule']['userId'];
    //             $scheduleTitle = $scheduleResponse['schedule']['name'];
    //             $scheduleTimeZone = $scheduleResponse['schedule']['timeZone'];

    //             $availabilityResponse = [];
    //             foreach ($request->workingDays as $day) {
    //                 foreach ($day as $key => $timeData) {
    //                     $currentDate = Carbon::now()->toDateString();
    //                     foreach ($timeData['startTime'] as $index => $startTime) {
    //                         $startTimeFormatted = Carbon::parse($startTime)->format('H:i');
    //                         $endTimeFormatted = Carbon::parse($timeData['endTime'][$index])->format('H:i');

    //                         $availabilityData = [
    //                             "scheduleId" => $scheduleId,
    //                             "days" => [$key],
    //                             "startTime" => $currentDate . 'T' . $startTimeFormatted . ':00.000Z',
    //                             "endTime" => $currentDate . 'T' . $endTimeFormatted . ':00.000Z'
    //                         ];

    //                         $availabilityResponse = Http::post($meetingApiBaseUrl . 'availabilities?apiKey=' . $apiKey, $availabilityData);

    //                         $availability = $availabilityResponse->json()['availability'];

    //                         if ($availabilityResponse->successful()) {
    //                             // Save availability details in database
    //                             $saveAvailability = new BookACallUserAvailability;
    //                             $saveAvailability->user_id = $request->user_id;
    //                             $saveAvailability->meeting_id = $scheduleUserId;
    //                             $saveAvailability->schedule_id = $scheduleId;
    //                             $saveAvailability->availability_id = $availability['id'];
    //                             $saveAvailability->schedule_title = $scheduleTitle;
    //                             $saveAvailability->availabilities = $availability;
    //                             $saveAvailability->timezone = $scheduleTimeZone;
    //                             $saveAvailability->save();
    //                         }
    //                     }
    //                 }
    //             }

    //             if ($availabilityResponse->successful()) {

    //             return response()->json([
    //             'status' => 'success',
    //             'data' => [
    //                 'userId' => 3,
    //                 'organizationId' =>1,
    //                 'title' => 'Rajdeep New Availibility',
    //                 'timeZone' => 'Asia/Kolkata',
    //                 'isDefault' => 0,
    //                 'updated_at' => now()->toISOString(),
    //                 'created_at' => now()->toISOString()
    //             ],
    //             'message' => 'Availability created successfully'
    //         ], 200);

    //             } else {
    //                 return response()->json([
    //                     'message' => 'An error occurred while adding availability',
    //                     'status' => 404
    //                 ], 404);
    //             }
    //         }
    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         Log::error('Exception occurred: ' . $e->getMessage());
    //         return response()->json(['error' => 'Something went wrong'], 500);
    //     }
    // }

    // Comment By Rajdeep

    public function createAvailability(Request $request)
{
    try {
        // Extract payload from request
        $payload = $request->all();

        // Get the userId from the payload
        $userId = $payload['userId'] ?? null;
        if (!$userId) {
            return response()->json(['message' => 'User ID is required in the payload.'], 400);
        }

        // Fetch the meeting_id from the database
        $meetingId = User::where('id', $userId)->value('meeting_id');
        if (!$meetingId) {
            return response()->json(['message' => 'Meeting ID not found for the given user ID.'], 404);
        }

        // Replace userId in the payload with meeting_id
        $payload['userId'] = $meetingId;

        // Get the base URL from .env file
        $baseApiUrl = env('MEETING_API_BASE_URL');

        // Append the endpoint to the base URL
        $apiEndpoint = rtrim($baseApiUrl, '/') . '/availabilities';

        // Log the payload for debugging
        \Log::info('Transformed Payload:', $payload);

        // Send the POST request
        $response = Http::post($apiEndpoint, $payload);

        // Log the status code
        \Log::info('API Status Code:', [$response->status()]);

        // Log the API response body for debugging
        \Log::info('API Response Body:', [$response->json()]);

        // Handle the response
        if ($response->successful()) {
            return response()->json(['message' => 'Availability created successfully!'], 200);
        } else {
            return response()->json(['message' => 'Failed to insert data.'], $response->status());
        }
    } catch (\Exception $e) {
        // Log the exception for debugging
        \Log::error('Error:', [$e->getMessage()]);
        return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}



    // public function editAvailability(Request $request, $scheduleId)
    // {
    //     try {
    //         $apiKey = env('API_KEY');
    //         $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

    //         // Update the schedule details
    //         $scheduleData = [
    //             "name" => $request->title,
    //             "timeZone" => $request->timezone,
    //         ];

    //         $scheduleResponse = Http::patch($meetingApiBaseUrl . 'schedules/' . $scheduleId . '?apiKey=' . $apiKey, $scheduleData);

    //         if (!$scheduleResponse->successful()) {
    //             return response()->json(['message' => 'Failed to update schedule', 'status' => 400], 400);
    //         }

    //         $scheduleDetails = $scheduleResponse->json()['schedule'];
    //         $scheduleUserId = $scheduleDetails['userId'];
    //         $scheduleTitle = $scheduleDetails['name'];
    //         $scheduleTimeZone = $scheduleDetails['timeZone'];

    //         // Delete all existing availabilities for the schedule
    //         $availabilityIds = BookACallUserAvailability::where('schedule_id', $scheduleId)->pluck('availability_id');

    //         $availabilityDatas = [];
    //         foreach ($availabilityIds as $availabilityId) {
    //             $removeAvailability = Http::delete($meetingApiBaseUrl . 'availabilities/' . $availabilityId . '?apiKey=' . $apiKey);

    //             BookACallUserAvailability::where('schedule_id', $scheduleId)->update([
    //                 'schedule_deleted' => "0"
    //             ]);
    //         }

    //         foreach ($request->workingDays as $day) {
    //             foreach ($day as $key => $timeData) {
    //                 $currentDate = Carbon::now()->toDateString();
    //                 foreach ($timeData['startTime'] as $index => $startTime) {
    //                     $startTimeFormatted = Carbon::parse($startTime)->format('H:i');
    //                     $endTimeFormatted = Carbon::parse($timeData['endTime'][$index])->format('H:i');

    //                     $scheduleId = (int) $scheduleId;

    //                     $availabilityData = [
    //                         "scheduleId" => $scheduleId,
    //                         'days' => [$key],
    //                         'startTime' => $currentDate . 'T' . $startTimeFormatted . ':00.000Z',
    //                         'endTime' => $currentDate . 'T' . $endTimeFormatted . ':00.000Z'
    //                     ];

    //                     $availabilityResponse = Http::post($meetingApiBaseUrl . 'availabilities/?apiKey=' . $apiKey, $availabilityData);

    //                     if (!$availabilityResponse->successful()) {
    //                         return response()->json(['message' => 'Failed to update availability', 'status' => 400], 400);
    //                     }else {

    //                         // Update existing availability
    //                         $availabilities = BookACallUserAvailability::create([
    //                             'schedule_id'=> $scheduleId,
    //                             'user_id' => $request->user_id,
    //                             'meeting_id' => $scheduleUserId,
    //                             'availability_id' => $availabilityResponse->json()['availability']['id'],
    //                             'schedule_title' => $scheduleTitle,
    //                             'availabilities' => $availabilityResponse->json()['availability'], // Assuming availabilities is a JSON field
    //                             'timezone' => $scheduleTimeZone,
    //                         ]);

    //                         $availabilityDatas[] = $availabilities;
    //                     }
    //                 }
    //             }
    //         }

    //         return response()->json([
    //             'status' => 'success',
    //             'data' => $availabilityDatas,
    //             'message' => 'Availability updated successfully'
    //         ], 200);

    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         Log::error('Exception occurred: ' . $e->getMessage());
    //         return response()->json(['error' => 'Something went wrong'], 500);
    //     }
    // }

    // public function editAvailability(Request $request, $scheduleId)
    // {
    // }

    public function editAvailability(Request $request,$scheduleId)
    {
        try {
            // Extract payload from request
            $payload = $request->all();

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'availabilities/'.$scheduleId;

            // Send the PUT request (assuming the endpoint supports PUT for updates)
            $response = Http::put($apiEndpoint, $payload);
            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                // Customize the success response format if needed
                $formattedResponse = [
                    'status' => 'success',
                    'data' => $responseData, // Adjust as per the response structure from the API
                    'message' => 'Availability updated successfully'
                ];

                return response()->json([
                'status' => 'success',
                'data' => $formattedResponse,
                'message' => 'Availability updated successfully'
            ], 200);
            } else {
                return response()->json(['message' => 'Failed to update data.'], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

//    public function createDuplicateAvailability($scheduleId)
//     {
//          try {
//             $apiKey = env('API_KEY');
//             $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

//              // Retrieve the availability record to duplicate
//              $availabilityToDuplicate = BookACallUserAvailability::where('schedule_id', $scheduleId)
//              ->select('user_id', 'meeting_id', 'schedule_id', 'availability_id', 'schedule_title', 'availabilities', 'timezone')
//              ->where('schedule_deleted', BookACallUserAvailability::SCHEDULE_ACTIVATED)
//              ->get();

//             if ($availabilityToDuplicate->isEmpty()) {
//                 return response()->json([
//                     'status' => 'error',
//                     'message' => 'No availability records found for the given schedule ID'
//                 ], 404);
//             }

//             $baseTitle = $availabilityToDuplicate[0]->schedule_title;
//             $title = $baseTitle . " - Copy";
//             $counter = 1;

//             while (BookACallUserAvailability::where('schedule_title', $title)->exists()) {
//                 $title = $baseTitle . " - Copy " . $counter;
//                 $counter++;
//             }


//             $scheduleData = [
//                 "name" => $title,
//                 "timeZone" => $availabilityToDuplicate[0]->timezone,
//                 "userId" => $availabilityToDuplicate[0]->meeting_id
//             ];

//             $scheduleData = [
//                 "name" => $title,
//                 "timeZone" => $availabilityToDuplicate['0']->timezone,
//                 "userId" => $availabilityToDuplicate['0']->meeting_id
//             ];

//             $scheduleResponse = Http::post($meetingApiBaseUrl . 'schedules?apiKey=' . $apiKey, $scheduleData)->json();
//             $scheduleId = $scheduleResponse['schedule']['id'];

//             $removeAvaialability = null;
//             foreach($scheduleResponse['schedule']['availability'] as $availability){
//                 $removeAvaialability = Http::delete($meetingApiBaseUrl . 'availabilities/'. $availability['id'] .'?apiKey=' . $apiKey);
//             }

//             if($removeAvaialability->successful()){
//                 foreach ($availabilityToDuplicate as $copiedAvailability) {
//                     $availabilityData = [
//                         "scheduleId" => $scheduleId,
//                         "days" => $copiedAvailability['availabilities']['days'],
//                         "startTime" => $copiedAvailability['availabilities']['startTime'],
//                         "endTime" => $copiedAvailability['availabilities']['endTime']
//                     ];

//                     $availabilityResponse = Http::post($meetingApiBaseUrl . 'availabilities?apiKey=' . $apiKey, $availabilityData);
//                     $availability = $availabilityResponse->json()['availability'];

//                     if ($availabilityResponse->successful()) {
//                         // Save availability details in database
//                         $saveAvailability = new BookACallUserAvailability;
//                         $saveAvailability->user_id = $availabilityToDuplicate['0']->user_id;
//                         $saveAvailability->meeting_id = $availabilityToDuplicate['0']->meeting_id;
//                         $saveAvailability->schedule_id = $scheduleId;
//                         $saveAvailability->availability_id = $availability['id'];
//                         $saveAvailability->schedule_title = $scheduleResponse['schedule']['name'];
//                         $saveAvailability->availabilities = $availability;
//                         $saveAvailability->timezone = $availabilityToDuplicate['0']->timezone;
//                         $saveAvailability->save();
//                     }

//                     Log::info($availabilityResponse);
//                 }

//                 return response()->json([
//                     'status' => 'success',
//                     'message' => 'Availability records duplicated successfully'
//                 ], 200);
//             }
//         } catch (\Exception $e) {
//             // Handle any exceptions
//             Log::error('Exception occurred: ' . $e->getMessage());
//             return response()->json(['error' => 'Something went wrong'], 500);
//         }
//     }


    public function createDuplicateAvailability(Request $request, $scheduleId)
    {
        try {
            // Prepare the payload
            $payload = $request->all();

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL
            $apiEndpoint = rtrim($baseApiUrl, '/') . '/copy-availability/' . $scheduleId;

            // Log the payload and endpoint for debugging
            \Log::info('Sending payload to API', ['payload' => $payload]);
            \Log::info('API Endpoint', ['apiEndpoint' => $apiEndpoint]);

            // Send the POST request with the payload
            $response = Http::post($apiEndpoint, $payload);

            // Log the response status and body for debugging
            \Log::info('API Status Code', ['status' => $response->status()]);
            \Log::info('API Response Body', ['response' => $response->body()]);

            // Handle the response

            if ($response->successful()) {
                  return response()->json([
                    'status' => 'success',
                    'message' => 'Availability records duplicated successfully'
                ], 200);
            } else {
                return response()->json(['message' => 'Failed to insert data.', 'error' => $response->body()], $response->status());
            }
        } catch (\Exception $e) {
            // Log the exception
            \Log::error('Error occurred', ['message' => $e->getMessage()]);
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }



    /**
     * delete availability of specific User.
     *
     * @return void
     */

//   public function deleteAvailability($scheduleId)
//     {
//          try {
//              $apiKey = env('API_KEY');
//              $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

//              $isEventAvailable = BookACallUserEvent::where('schedule_id', $scheduleId)->where('event_status', BookACallUserEvent::ACTIVE_EVENT)->first();

//              if($isEventAvailable){
//                 return response()->json([
//                     'message' => "To delete this availability, first change its associated event's availability.",
//                     'status' => 404
//                 ], 404);
//              }else{
//                 $removeSchedule = Http::delete($meetingApiBaseUrl . 'schedules/' . $scheduleId . '?apiKey=' . $apiKey);
//              }

//              if ($removeSchedule->successful()) {
//                  $removeAvailability = BookACallUserAvailability::where('schedule_id', $scheduleId)
//                      ->update(['schedule_deleted' => BookACallUserAvailability::SCHEDULE_DELETED]);

//                  if ($removeAvailability) {
//                      return response()->json([
//                          'status' => 'success',
//                          'data' => [],
//                          'message' => 'Availability Deleted successfully'
//                      ], 200);
//                  } else {
//                      return response()->json([
//                          'message' => 'An error occurred while updating availability',
//                          'status' => 404
//                      ], 404);
//                  }
//              }
//         } catch (\Exception $e) {
//              // Handle any exceptions
//              \Log::error('Exception occurred: ' . $e->getMessage());
//              return response()->json(['error' => 'Something went wrong'], 500);
//         }
//     }


    public function deleteAvailability($scheduleId)
    {

        try {
                // Get the base URL from .env file or configuration
                $baseApiUrl = env('MEETING_API_BASE_URL');
                    $baseApiUrl = env('MEETING_API_BASE_URL');

                // Build the full API endpoint URL with query parameters\

                  $apiEndpoint = $baseApiUrl . 'availabilities/'.$scheduleId;

                \Log::info("Deleting URL: " . $apiEndpoint);

                // Send the DELETE request
                $response = Http::delete($apiEndpoint);

                // Handle the response
                if ($response->successful()) {
                    return response()->json(['message' => 'Availability deleted successfully'], 200);
                } else {
                    \Log::error("Failed to delete data: " . $response->body());
                    return response()->json(['message' => 'Failed to delete availability.'], $response->status());
                }
            } catch (\Exception $e) {
                \Log::error("Error deleting availability: " . $e->getMessage());
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
            }
    }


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
