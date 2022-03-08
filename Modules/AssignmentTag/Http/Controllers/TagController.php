<?php

namespace Modules\AssignmentTag\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\AssignmentTag\Http\Requests\StoreAndUpdateRequest;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;

class TagController extends Controller
{
    private TagRepositoryInterface $assignmentTagRepo;

    /**
     * @param TagRepositoryInterface $assignmentTagRepo
     */
    public function __construct(TagRepositoryInterface $assignmentTagRepo)
    {
        $this->assignmentTagRepo = $assignmentTagRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return TagResource::collection($this->assignmentTagRepo->all());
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
            ['tag' => TagResource::make($assignmentTag)],
            'Tag is created successfully',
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
            return $this->apiResponse([], 'Tag Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->assignmentTagRepo->update(
            $id,
            $request->only(['type', 'name', 'status', 'updated_by'])
        );
        return $this->apiResponse(
            [
                'tag' => TagResource::make(
                    $this->assignmentTagRepo->findById($id)
                )
            ],
            'Tag updated successfully'
        );
    }
}
