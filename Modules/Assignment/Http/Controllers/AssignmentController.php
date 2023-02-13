<?php

namespace Modules\Assignment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Traits\ActivationAndDeactivationProcess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Requests\StoreAssignmentRequest;
use Modules\Assignment\Http\Requests\UpdateAssignmentRequest;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Assignment\Http\Traits\AssignmentTrait;
use Spatie\Activitylog\Models\Activity;
use Throwable;

class AssignmentController extends Controller
{
    use AssignmentTrait, ActivationAndDeactivationProcess;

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
            $this->assignmentRepo->allWithSearch(['*'], $rows)
        )->additional([
            'meta' => [
                'total_assignment' => count(
                    $this->assignmentRepo->total_assignment()
                ),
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
     * @param Request $request
     * @return JsonResponse
     */
    public function changeStatus(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'assignment_ids' => ['required', 'array'],
            'assignment_ids.*' => ['exists:assignments,id'],
            'comment' => ['required', 'string'],
            'status' => ['required', 'in:activate,deactivate']
        ])->validate();

        if ($request['status'] === 'deactivate') {
            Assignment::query()
                ->whereIn('id', $request['assignment_ids'])
                ->update(['status' => Assignment::STATUS_DEACTIVE]);

            // Deactivate Users
            $this->addActivityLogsAndComments(
                $request['assignment_ids'],
                $request,
                'assignment_activation_and_deactivation',
                Assignment::class,
                'assignment_deactivated',
                0
            );

            return apiResponse(
                [],
                'Assignments deactivated successfully',
                statusCode: 200
            );
        }

        Assignment::query()
            ->whereIn('id', $request['assignment_ids'])
            ->update(['status' => Assignment::STATUS_ACTIVE]);

        // Activate Users
        $this->addActivityLogsAndComments(
            $request['assignment_ids'],
            $request,
            'assignment_activation_and_deactivation',
            Assignment::class,
            'assignment_activated',
            1
        );

        return apiResponse(
            [],
            'Assignments activated successfully',
            statusCode: 200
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

    /**
     * @param Assignment $assignment
     * @return mixed
     */
    public function activityLogs(Assignment $assignment): mixed
    {
        $rows = 15;
        $columns = ['*'];
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::forSubject($assignment)
            ->with([
                'causer' => function ($query) {
                    $query->select('id', 'full_name');
                }
            ])
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityLogResource::collection(
            $paginator
        )->additional([
            'meta' => [
                'next_page_url' => $paginator->nextPageUrl(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'range' => [
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total()
                ]
            ]
        ]);
    }
}
