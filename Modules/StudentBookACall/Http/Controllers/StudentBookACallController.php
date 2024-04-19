<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\EventsTrait;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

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
     * Show the specified resource.
     * @param int $userId
     * @return AnonymousResourceCollection
     */
    public function getUserEvent($userId)
    {
        return $this->getSpecificUserEvent($userId);
    }
}
