<?php

namespace Modules\StudentBookACall\Http\Traits;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Modules\StudentBookACall\Transformers\MeetingResource;
use Modules\StudentBookACall\Transformers\StudentMeetingResource;

trait StudentMeetingTrait
{
    public function studentMeetings(Request $request)
    {
        $rows = $request->has('rows') ? (int) $request->rows : 15;
        $studentId = Auth::user()->id;
        $request->merge(['studentId' => $studentId]);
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

        return StudentMeetingResource::collection(
            $this->studentMeetingRepository->allWithSearch(
                ['*'],
                ['instructor', 'event'],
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
