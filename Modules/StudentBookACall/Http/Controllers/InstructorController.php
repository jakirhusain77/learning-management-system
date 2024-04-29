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
        $rows = 1;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $totalCalls = BookACallMeeting::count();
        $passedCalls = BookACallMeeting::whereDate('start_time', '<', Carbon::today('Asia/Kolkata'))->count();
        $todaysCalls = BookACallMeeting::whereDate('start_time', Carbon::today('Asia/Kolkata'))->count();
        $upcomingCalls = BookACallMeeting::where('start_time', '>=', Carbon::tomorrow('Asia/Kolkata'))->count();

        return InstructorResource::collection(
            $this->instructorRepository->allWithSearch(
                ['*'],
                ['instructor_results'],
                $rows
            )
        )->additional([
            'meta' => [
                'today_calls' => $todaysCalls,
                'upcomming_calls' => $upcomingCalls,
                'passedCalls' => $passedCalls,
                'totalCalls' => $totalCalls,
                'missedCall' => 0,
                'cancelCall' => 0,
                'total_instructor' => $this->instructorRepository->totalInstructors(),
                'total_active_instructor' => $this->instructorRepository->totalActiveInstructors(),
                'total_deactive_instructor' => $this->instructorRepository->totalDeactiveInstructors(),

                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('studentbookacall::create');
    }
}
