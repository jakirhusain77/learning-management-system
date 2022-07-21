<?php

namespace Modules\Topic\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Topic\Http\Resources\TopicResource;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;

class TopicController extends Controller
{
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
        return TopicResource::collection(
            $this->topicRepo->allWithSearch()
        )->additional([
            'meta' => [
                'total_topic' => $this->topicRepo->total_topic()
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->topicRepo->searchTopics());
    }

    /**
     * @return JsonResponse
     */
    public function searchTopicsWithArray(): JsonResponse
    {
        return apiResponse($this->topicRepo->searchTopicsWithArray());
    }
}
