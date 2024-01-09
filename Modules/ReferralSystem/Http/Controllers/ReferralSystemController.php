<?php

namespace Modules\ReferralSystem\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ReferralSystem\Http\Resources\CourseSpecificResouce;
use Modules\ReferralSystem\Http\Resources\CourseSpecificResource;
use Modules\ReferralSystem\Http\Resources\GeneralResource;
use Modules\ReferralSystem\Http\Resources\ReferralSystemResource;
use Modules\ReferralSystem\Repositories\Interfaces\ReferralSystemInterfaceRepository;
use Modules\Student\Entities\Student;


class ReferralSystemController extends Controller
{

     public function __construct(
        private ReferralSystemInterfaceRepository $referralRepo,
    ) {
    }
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function referralSystem(Request $request,Student $student)
    {
        $data =  Student::query()
        ->searchAndFilterForReferral($request->all())
        ->where('id',$student->id)->get();
        return  ReferralSystemResource::collection($data);

        
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function general(Request $request,Student $student)
    {
        $data =  Student::query()
        ->where('id',$student->id)->get();
        return  GeneralResource::collection($data);
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function courseSpecific(Request $request,Student $student)
    {
        $data =  Student::query()
        ->where('id',$student->id)
        ->get();
        return  CourseSpecificResource::collection($data);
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
        return view('referralsystem::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('referralsystem::edit');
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
