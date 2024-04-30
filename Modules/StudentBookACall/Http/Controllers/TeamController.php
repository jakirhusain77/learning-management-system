<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Http\Traits\TeamTrait;
use Modules\StudentBookACall\Repositories\Interfaces\TeamsRepositoryInterface;
use Modules\StudentBookACall\Transformers\TeamResource;

class TeamController extends Controller
{
    use TeamTrait;
    public function __construct(
        protected TeamsRepositoryInterface $teamRepository,
    ) {
    }
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return TeamResource::collection(
            $this->teamRepository->allWithSearch(
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                'total_teams' => $this->teamRepository->totalTeams(),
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
        return view('studentbookacall::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        $team = Team::findOrFail($id); // Retrieve the team by its ID

        $team->update(['title' => $request->title]); // Update the title

        // Return response with updated team data and success message
        return response()->json([
            'status' => 'success',
            'team' => $team->fresh(),
            'message' => 'Team updated successfully'
        ], 200);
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
