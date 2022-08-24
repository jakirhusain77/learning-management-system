<?php

namespace Modules\Topic\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Topic\Http\Traits\TopicTrait;
use Modules\Topic\Http\Resources\SearchTopicResource;
use Modules\Topic\Http\Resources\TopicResource;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;

class TopicController extends Controller
{

    use TopicTrait;

    private TopicRepositoryInterface $topicRepo;

    public function __construct(TopicRepositoryInterface $topicRepo)
    {
        $this->topicRepo = $topicRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return TopicResource::collection(
            $this->topicRepo->allWithSearch(
                columns: ['*'],
                relations: [],
                count: $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->topicRepo->total_topic(),
                'total_topic' => $this->topicRepo->total_topic(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function search(): AnonymousResourceCollection
    {
        return SearchTopicResource::collection(
            $this->topicRepo->searchTopics()
        )->additional([
            'meta' => [
                'total' => $this->topicRepo->searchTopicsCount(),
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchTopicsWithArray(): JsonResponse
    {
        return apiResponse($this->topicRepo->searchTopicsWithArray());
    }
}
