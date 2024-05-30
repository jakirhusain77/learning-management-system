<?php

namespace Modules\StudentBookACall\Http\Traits;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\BookACallUserAvailability;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\StudentBookACall\Transformers\MeetingResource;
use Modules\StudentBookACall\Transformers\StudentMeetingResource;

trait StudentMeetingTrait
{
    public function studentMeetings(Request $request)
    {
        $timezone = TimezoneHelper::getUserTimezone(Auth::user()->id);
        $rows = $request->has('rows') ? (int) $request->rows : 15;
        $studentId = Auth::user()->id;
        $request->merge(['studentId' => $studentId]);

        $request->merge($request->except('start_time'));

        if ($request->meeting_status == "cancelled_calls") {
            $request->merge(['meeting_status' => "CANCELLED"]);
        } else if ($request->meeting_status == "upcoming_calls") {
            $request->merge(['start_time' => Carbon::now($timezone)->addSeconds(1)->format('Y-m-d H:i:s')]);
        } else if ($request->meeting_status == "passed_calls") {
            $request->merge(['start_time' => Carbon::now($timezone)->subSecond(1)->format('Y-m-d H:i:s')]);
        }

        return StudentMeetingResource::collection(
            $this->studentMeetingRepository->allWithSearch(
                ['*'],
                ['instructor', 'event', 'team', 'course'],
                $rows
            )
        )->additional([
            'meta' => [
                'total_meeting' => $this->studentMeetingRepository->totalMeetings([
                    'meetings' => function ($query) use ($studentId) {
                        $query->where('student_id', $studentId);
                    }
                ]),
                'range' => $this->calculateRangeForCursor($rows)
            ],
        ]);
    }

   public function getSlots(Request $request)
    {
        $apiKey = env('API_KEY');
        $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

        $currentDate = substr(Carbon::now(), 0, 10);

        if(substr($request->startTime, 0, 10) == $currentDate){

            // Create a Carbon instance in IST
            $timeInIST = Carbon::createFromFormat('Y-m-d H:i:s', Carbon::now(), 'Asia/Kolkata');

            // Convert the time to UTC
            $startTime = $timeInIST->setTimezone('UTC');

        }else{
            $startTime = $request->startTime;
        }

        $user_id = BookACallUserEvent::where('event_id', $request->eventTypeId)->value('user_id');

        // Get availability IDs for the user
        $availabilityIds = BookACallUserAvailability::where('user_id', $user_id)->pluck('availability_id');

        $mergedSlots = [];
        $error = 200;

        if($availabilityIds){
            foreach($availabilityIds as $availabilityId) {
                $availabilityResponse = Http::get("$meetingApiBaseUrl/availabilities/$availabilityId?apiKey=$apiKey");

                if(!$availabilityResponse->successful()) {
                    $error = $availabilityResponse->status();
                    continue;
                }

                $availability = $availabilityResponse->json();
                $date = new \DateTime($startTime);
                $weekdayNumber = $date->format('N');

                if(isset($availability['availability']['days']) && in_array($weekdayNumber, $availability['availability']['days'])) {
                    $response = Http::get(
                        "$meetingApiBaseUrl/slots?apiKey=$apiKey&eventTypeId={$request->eventTypeId}&startTime={$startTime}&endTime={$request->endTime}"
                    );
                    return $response->json();
                    if($response->successful()) {
                        $slots = $response->json();
                        $mergedSlots = array_merge($mergedSlots, $slots);

                        return response()->json([
                            'status' => 'success',
                            'data' => $response->json(),
                            'message' => 'Slots fetched successfully'
                        ], 200);

                    } else {
                        $error = $response->status();
                        return response()->json(['error' => 'Failed to fetch slots'], $error?: 200);
                    }
                }else {
                    return response()->json(['error' => 'Failed to fetch slots'], 200);
                }
            }
        } else {
            return response()->json(['error' => 'Failed to fetch slots'], 200);
        }
    }

    public function storeStudentReview(Request $request)
    {
        try {
            $studentId = Auth::user()->id;

            $meeting = BookACallMeeting::where('student_id', $studentId)->where('meeting_id', $request->meeting_id)->update([
                'student_comment' => $request->review
            ]);

            if ($meeting) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Review Submitted Successfully'
                ], 200);
            } else {
                throw new \Exception('Failed to add review', 500);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }
    }


    /**
     * @param $rows
     * @return array
     */
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->studentMeetingRepository->allWithSearchWithOutPaginationCount();
        $from = 1;
        $to = min($totalRecordsCount, $rows);

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->studentMeetingRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalBeforeCursor + 1;
                $to = min($totalRecordsCount, $rows + $totalBeforeCursor);
            } else {
                $totalAfterCursor = $this->studentMeetingRepository->allWithSearchCountWithPreviousPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalRecordsCount - ($rows + $totalAfterCursor - 1);
                $to = $totalRecordsCount - $totalAfterCursor;
            }
        }

        return [
            'from' => $from,
            'to' => $to,
            'total' => $totalRecordsCount
        ];
    }
}
