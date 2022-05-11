<?php

namespace Modules\StudentDashboard\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;

class StudentDashboardController extends Controller
{
    private StudentDashboardRepositoryInterface $studentDashboardRepo;

    public function __construct(StudentDashboardRepositoryInterface $studentDashboardRepo)
    {
        $this->studentDashboardRepo = $studentDashboardRepo;
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return LatestAssignmentResource::collection($this->studentDashboardRepo->getPendingAssignmentLatestFive(auth()->user()->id));
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('studentdashboard::create');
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
        return view('studentdashboard::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('studentdashboard::edit');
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
