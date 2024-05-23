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

        // Eager load meetings and other necessary relationships
        $instructors = $this->instructorRepository->allWithSearch(
            ['*'],
            ['instructor_results', 'meetings'],
            $rows
        );

        // Use collection methods to calculate statistics from the loaded relationships
        $totalCalls = 0;
        $passedCalls = 0;
        $todaysCalls = 0;
        $upcomingCalls = 0;
        $cancelledCalls = 0;
        $missedCalls = 0;

        foreach ($instructors as $instructor) {
            $meetings = $instructor->meetings;

            $totalCalls += $meetings->count();
            $passedCalls += $meetings->where('meeting_date', '<', Carbon::today($timezone))->count();
            $todaysCalls += $meetings->where('meeting_date', Carbon::today($timezone))->count();
            $upcomingCalls += $meetings->where('meeting_date', '>=', Carbon::tomorrow($timezone))->count();
            $cancelledCalls += $meetings->where('meeting_status', "CANCELLED")->count();
            $missedCalls += $meetings->where('meeting_status', "MISSED")->count();
        }

        return InstructorResource::collection($instructors)->additional([
            'meta' => [
                'todaysCalls' => $todaysCalls,
                'upcomingCalls' => $upcomingCalls,
                'passedCalls' => $passedCalls,
                'totalCalls' => $totalCalls,
                'missedCalls' => $missedCalls,
                'cancelledCalls' => $cancelledCalls,
                'total_instructor' => $this->instructorRepository->totalInstructors(),
                'total_active_instructor' => $this->instructorRepository->totalActiveInstructors(),
                'total_deactive_instructor' => $this->instructorRepository->totalDeactiveInstructors(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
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
