<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\EventsTrait;

class StudentBookACallController extends Controller
{
    use EventsTrait;
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return view('studentbookacall::index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */

    public function createEvent(Request $request)
    {
        return $this->createInstructorEvent($request);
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
     * @param int $userId
     * @return Renderable
     */
    public function getUserEvent($userId)
    {
        return $this->getSpecificUserEvent($userId);
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('studentbookacall::edit');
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
