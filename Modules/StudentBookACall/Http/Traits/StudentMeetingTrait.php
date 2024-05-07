<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Jobs\MeetingsCsvExportJob;
use Modules\StudentBookACall\Transformers\MeetingResource;

trait StudentMeetingTrait
{
    public function myMeetings(Request $request, int $studentId): AnonymousResourceCollection
    {

        $rows = $request->has('rows') ? (int) $request->rows : 15;

        $request->merge(['userId' => $studentId]);
        $request->merge($request->except('meeting_date'));
        if ($request->meeting_status == "missed_calls") {
            $request->merge(['meeting_status' => "MISSED"]);
        } else if ($request->meeting_status == "cancelled_calls") {
            $request->merge($request->except('meeting_date'));
            $request->merge(['meeting_status' => "CANCELLED"]);
        } else if ($request->meeting_status == "today_calls") {
            $request->merge(['meeting_date' => Carbon::today('Asia/Kolkata')->format('Y-m-d')]);
        } else if ($request->meeting_status == "upcoming_calls") {
            $request->merge(['meeting_date' => Carbon::tomorrow('Asia/Kolkata')->format('Y-m-d')]);
        } else if ($request->meeting_status == "passed_calls") {
            $today = Carbon::today('Asia/Kolkata');
            $yesterday = $today->subDay();
            $formattedYesterday = $yesterday->format('Y-m-d');
            $request->merge(['meeting_date' => $formattedYesterday]);
        } else {
            $request->merge(['meeting_date' => Carbon::today('Asia/Kolkata')->format('Y-m-d')]);
        }

        return MeetingResource::collection(
            $this->meetingRepository->allWithSearch(
                ['*'],
                ['student'],
                $rows
            )
        )->additional([
            'meta' => [
                'total_meeting' => $this->meetingRepository->totalMeetings([
                    'meetings' => function ($query) use ($studentId) {
                        $query->where('user_id', $studentId);
                    }
                ]),
                'range' => $this->calculateRangeForCursor($rows)
            ],
        ]);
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
        $totalRecordsCount = $this->meetingRepository->allWithSearchWithOutPaginationCount();
        $from = 1;
        $to = min($totalRecordsCount, $rows);

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->meetingRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalBeforeCursor + 1;
                $to = min($totalRecordsCount, $rows + $totalBeforeCursor);
            } else {
                $totalAfterCursor = $this->meetingRepository->allWithSearchCountWithPreviousPageCursor(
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
