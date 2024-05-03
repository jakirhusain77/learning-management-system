<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Http\Traits\TeamTrait;
use Modules\StudentBookACall\Jobs\TeamCsvExportJob;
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
    public function index()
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

    public function update(Request $request, $id)
    {
        $team = Team::findOrFail($id);

        $team->update(['title' => $request->title]);

        return response()->json([
            'status' => 'success',
            'team' => $team->fresh(),
            'message' => 'Team updated successfully'
        ], 200);
    }

    public function export(Request $request): JsonResponse
    {
        // Get the currently authenticated user
        $user = Auth::user();

        // Dispatch the job to export team data for the authenticated user
        if ($user) {
            TeamCsvExportJob::dispatch($request->all(), $user);
        } else {
            return apiResponse('Unauthorized', '', 401);
        }

        // Return a response indicating that the export process has started
        return apiResponse('', 'Team CSV file exporting started');
    }
}
