<?php

namespace Modules\NPS\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class NPSController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return response([
            "totalEligible"     => 56,
            "totalSubmitted"    => "9 (16.07%)",
            "countPro"          => "3(33.33%)",
            "countPassive"      => "3(33.33%)",
            "countDetractor"    => "3(33.33%)",
            "nps"               => 0,
            "allData"           => [
                ["Number", "Count", "{role: \"style\"}"], 
                [0, 0, "color:#f5685a"], 
                [1, 0, "color:#f5685a"],
                [2, 0, "color:#f5685a"],
                [3, 0, "color:#f5685a"],
                [4, 2, "color:#f5685a"],
                [5, 0, "color:#f5685a"],
                [6, 1, "color:#f5685a"],
                [7, 3, "color:#f5685a"],
                [8, 0, "color:#f5685a"],
                [9, 1, "color:#f5685a"],
                [10, 2, "color:#f5685a"],
            ]
        ]);
        return response([
            
        ]);
        return view('nps::index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('nps::create');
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
        return view('nps::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('nps::edit');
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
