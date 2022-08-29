<?php

namespace Modules\Assignment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Requests\StoreBootcampAssignmentRequest;
use Modules\Assignment\Http\Requests\UpdateBootcampAssignmentRequest;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Assignment\Http\Traits\AssignmentTrait;
use Throwable;

class BootcampAssignmentController extends Controller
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
                'total' => $this->assignmentRepo->allWithSearchTotal(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param StoreBootcampAssignmentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreBootcampAssignmentRequest $request): JsonResponse
    {
        return apiResponse(
            [
                'assignment' => AssignmentResource::make(
                    $this->createAssignment($request)->fresh()
                )
            ],
            'Bootcamp Assignment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateBootcampAssignmentRequest $request
     * @param Assignment $assignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(
        UpdateBootcampAssignmentRequest $request,
        Assignment $assignment
    ): JsonResponse {
        $this->updateAssignment($request, $assignment);
        return apiResponse(
            [
                'assignment' => AssignmentResource::make($assignment->fresh())
            ],
            'Bootcamp Assignment updated successfully'
        );
    }
}
