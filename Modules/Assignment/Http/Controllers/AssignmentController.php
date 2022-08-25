<?php

namespace Modules\Assignment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Requests\StoreAssignmentRequest;
use Modules\Assignment\Http\Requests\UpdateAssignmentRequest;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Assignment\Http\Traits\AssignmentTrait;
use Throwable;

class AssignmentController extends Controller
{
    use AssignmentTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return AssignmentResource::collection(
            $this->assignmentRepo->allWithSearch(
                ['*'],
                $rows
            )
        )->additional([
            'meta' => [
                'total_assignment' => count($this->assignmentRepo->total_assignment()),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param StoreAssignmentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        return apiResponse(
            [
                'assignment' => AssignmentResource::make(
                    $this->createAssignment($request)->fresh()
                )
            ],
            'Assignment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateAssignmentRequest $request
     * @param Assignment $assignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(
        UpdateAssignmentRequest $request,
        Assignment $assignment
    ): JsonResponse {
        $this->updateAssignment($request, $assignment);
        return apiResponse(
            [
                'assignment' => AssignmentResource::make($assignment->fresh())
            ],
            'Assignment updated successfully'
        );
    }
}
