<?php

namespace Modules\AssignmentTag\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\AssignmentTag\Http\Requests\StoreAndUpdateRequest;
use Modules\AssignmentTag\Http\Resources\AssignmentTagResource;
use Modules\AssignmentTag\Repositories\Interfaces\AssignmentTagRepositoryInterface;

class AssignmentTagController extends Controller
{
    private AssignmentTagRepositoryInterface $assignmentTagRepo;

    /**
     * @param AssignmentTagRepositoryInterface $assignmentTagRepo
     */
    public function __construct(
        AssignmentTagRepositoryInterface $assignmentTagRepo
    ) {
        $this->assignmentTagRepo = $assignmentTagRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return AssignmentTagResource::collection(
            $this->assignmentTagRepo->all()
        );
    }

    /**
     * @param StoreAndUpdateRequest $request
     * @return JsonResponse
     */
    public function store(StoreAndUpdateRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $assignmentTag = $this->assignmentTagRepo->create(
            $request->only(['type', 'name', 'status', 'created_by'])
        );

        return $this->apiResponse(
            ['assignment_tag' => AssignmentTagResource::make($assignmentTag)],
            'Assignment Tag is created successfully',
            statusCode: 201
        );
    }

    /**
     * @param StoreAndUpdateRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(StoreAndUpdateRequest $request, $id): JsonResponse
    {
        if (!$this->assignmentTagRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Assignment Tag Not Found',
                'error',
                404
            );
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->assignmentTagRepo->update(
            $id,
            $request->only(['type', 'name', 'status', 'updated_by'])
        );
        return $this->apiResponse(
            [
                'assignment_tag' => AssignmentTagResource::make(
                    $this->assignmentTagRepo->findById($id)
                )
            ],
            'Assignment Tag updated successfully'
        );
    }
}
