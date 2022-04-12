<?php

namespace Modules\AssignmentTag\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\AssignmentTag\Http\Requests\StoreAndUpdateRequest;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\AssignmentTag\Http\Resources\TagSearchResource;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;

class TagController extends Controller
{
    private TagRepositoryInterface $tagRepo;

    /**
     * @param TagRepositoryInterface $tagRepo
     */
    public function __construct(TagRepositoryInterface $tagRepo)
    {
        $this->tagRepo = $tagRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return TagResource::collection($this->tagRepo->all());
    }

    /**
     * @param StoreAndUpdateRequest $request
     * @return JsonResponse
     */
    public function store(StoreAndUpdateRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $assignmentTag = $this->tagRepo->create(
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
        if (!($tag = $this->tagRepo->findById($id))) {
            return $this->apiResponse([], 'Tag Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->tagRepo->update(
            $id,
            $request->only(['type', 'name', 'status', 'updated_by'])
        );
        return $this->apiResponse(
            [
                'tag' => TagResource::make($tag->fresh())
            ],
            'Tag updated successfully'
        );
    }

    /**
     * @return array
     */
    public function search(): array
    {
        return [
            'data' => TagSearchResource::collection(
                $this->tagRepo->searchTags()
            )
        ];
    }
}
