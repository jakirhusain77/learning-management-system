<?php

namespace Modules\Topic\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Modules\Topic\Http\Requests\StoreTopicDocDetail;
use Modules\Topic\Http\Requests\UpdateTopicDocDetail;
use Modules\Topic\Http\Resources\TopicDocDetailsResource;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;

class TopicDocDetailsController extends Controller
{
    private TopicDocDetailRepositoryInterface $topicDocDetailRepo;

    public function __construct(
        TopicDocDetailRepositoryInterface $topicDocDetailRepo
    ) {
        $this->topicDocDetailRepo = $topicDocDetailRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return TopicDocDetailsResource::collection(
            $this->topicDocDetailRepo->all()
        );
    }

    /**
     * @param StoreTopicDocDetail $request
     * @return JsonResponse
     */
    public function store(StoreTopicDocDetail $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);

        $topicDocDetail = $this->topicDocDetailRepo->create($request->all());

        return $this->apiResponse(
            [
                'topic_doc_detail' => TopicDocDetailsResource::make(
                    $topicDocDetail
                )
            ],
            'Topic doc detail created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateTopicDocDetail $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateTopicDocDetail $request, $id): JsonResponse
    {
        if (!$this->topicDocDetailRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Topic doc detail Not Found',
                'error',
                404
            );
        }
        $this->topicDocDetailRepo->update($id, $request->validated());
        return $this->apiResponse(
            [
                'topic_doc_detail' => TopicDocDetailsResource::make(
                    $this->topicDocDetailRepo->findById($id)
                )
            ],
            'Topic doc detail updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->topicDocDetailRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Topic doc detail Not Found',
                'error',
                404
            );
        }

        $this->topicDocDetailRepo->delete($id);
        return $this->apiResponse([], 'Topic doc detail deleted successfully');
    }
}
