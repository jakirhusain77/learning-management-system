<?php

namespace Modules\StudentDashboardManagement\Http\Controllers;

use App\Http\Traits\ActivityLog;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller;
use Modules\StudentDashboardManagement\Http\Requests\StoreJourneyStepRequest;
use Modules\StudentDashboardManagement\Http\Resources\JourneyStpesResource;
use Modules\StudentDashboardManagement\Repositories\Interfaces\StudentDashboardManagementRepositoryInterface;
use Modules\StudentDashboardManagement\Repositories\Classes\StudentDashboardManagementRepository;
use Modules\StudentDashboardManagement\Http\Resources\StudentDashboardResource;
use Modules\StudentDashboardManagement\Http\Traits\StudentDashboardManagementTrait;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class StudentDashboardManagementController extends Controller
{
    use StudentDashboardManagementTrait;
    use ActivityLog;

    protected StudentDashboardManagementRepository $studentDashboardManagementRepo;
    public function __construct(
        //  StudentDashboardManagementRepository $studentDashboardManagementRepo
        StudentDashboardManagementRepositoryInterface $studentDashboardManagementRepo
    ){
         $this->studentDashboardManagementRepo = $studentDashboardManagementRepo;

    }
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request)
    {
        $rows = (int) request('rows', 15);

             $data = $this->studentDashboardManagementRepo->allWithSearch(
                [
                   '*'
                ],
                ['students' => function($query) {
                    $query->select('id', 'full_name', 'email', 'phone', 'reg_code');
                },
                'subject',
                // 'steps' => function($query) {
                //     $query->select('title', 'parent_id', 'sequence_id');
                // }
                // 'enrollment' => function($query) {
                //     $query->select('id', 'batch_id', 'status', 'dashboard_journey_steps');
                // }
                ],
                $rows
            );
            // return $data;

            return StudentDashboardResource::collection($data)->additional([
            'meta' => [
                'total' => $data->count(),
                // 'range' => $this->calculateRangeForCursor($rows)
            ]
            ]);

    }

    /**
     * @return Collection
    */
    public function saveJourneySteps(StoreJourneyStepRequest $request)
    {
        // dd('test');
        // return $request->all();

        $response = $this->createJourneySteps($request->all());

        return $response;
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('studentdashboardmanagement::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('studentdashboardmanagement::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('studentdashboardmanagement::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }
    
    
}
