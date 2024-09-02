<?php

namespace Modules\AssignmentSendingLog\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Http\Resources\AssignmentLogDetailsResources;
use Modules\AssignmentSendingLog\Http\Resources\AssignmentLogResources;
use Modules\AssignmentSendingLog\Http\Traits\AssignmentSendingLogTrait;

class AssignmentSendingLogController extends Controller
{
    use AssignmentSendingLogTrait;

    /**
     * Display a listing of the resource.
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return AssignmentLogResources::collection(
            $this->assignmentLogRepo->allWithSearch(
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                'total'         => $this->assignmentLogRepo->totalRecord(),
                'total_record'  => $this->assignmentLogRepo->totalRecord(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param AssignmentLog $assignmentLog
     * @return JsonResponse
     */
    public function show(AssignmentLog $assignmentLog): JsonResponse
    {
        return apiResponse([
            'general' => AssignmentLogDetailsResources::make($assignmentLog),
            'total' => [
                'successfull' => $this->assignmentLogMappingRepo
                    ->getSuccessfulStudentCount($assignmentLog->id),
                'unsuccessfull' => $this->assignmentLogMappingRepo
                    ->getUnsuccessfulStudentCount($assignmentLog->id)
            ]
        ]);
    }
}
