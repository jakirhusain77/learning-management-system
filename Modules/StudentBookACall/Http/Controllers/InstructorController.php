<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Transformers\InstructorResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Maatwebsite\Excel\Excel;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\StudentBookACall\Http\Traits\InstructorTrait;
use Modules\StudentBookACall\Repositories\Interfaces\InstructorRepositoryInterface;

class InstructorController extends Controller
{
    use InstructorTrait;

    public function __construct(
        protected InstructorRepositoryInterface $instructorRepository,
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
        $user_id = null;
        $timezone = TimezoneHelper::getUserTimezone($user_id);

        // $today = Carbon::today($timezone);

        // $meetings = BookACallMeeting::select('meeting_date', 'meeting_status')->where('event_status',BookACallMeeting::ACTIVE_EVENT)->get();

        // Calculate counts in memory
        // $totalCalls = $meetings->count();
        // $passedCalls = $meetings->where('meeting_date', '<', $today)->whereNotIn('meeting_status', ['MISSED', 'CANCELLED'])->count();
        // $todaysCalls = $meetings->where('meeting_date','=', $today)->whereNotIn('meeting_status', ['MISSED', 'CANCELLED'])->count();
        // $upcomingCalls = $meetings->where('meeting_date', '>', $today)->whereNotIn('meeting_status', ['MISSED', 'CANCELLED'])->count();
        // $cancelledCalls = $meetings->where('meeting_status', 'CANCELLED')->count();
        // $missedCalls = $meetings->where('meeting_status', 'MISSED')->count();

        // Eager load instructors with their relationships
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

        //  return MeetingResource::collection($meetings)->additional([
        //     'meta' => [
        //         $this->calculateRangeForCursor($rows),
        //         // 'range' => $this->calculateRangeForCursor($rows),
        //         // 'today_calls' => $this->meetingRepository->todayCalls(),
        //         // 'upcoming_calls' => $this->meetingRepository->upcomingMeetingsCallsCount(),
        //         // 'missed_calls' => $this->meetingRepository->missedCallsCount(),
        //         // 'cancelled_calls' => $this->meetingRepository->cancelledCallsCount(),
        //         // 'passed_meetings_count' => $this->meetingRepository->passedCallsCount(),
        //     ],
        // ]);
    }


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
                    'message' => 'Review Submitted Successfully'
                ], 200);
            } else {
                throw new \Exception('Failed to add review', 500);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
        }
    }
}
