<?php

namespace Modules\Topic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Modules\Topic\Entities\TopicDocDetail;
use Modules\Topic\Http\Requests\StoreTopicDocDetail;
use Modules\Topic\Http\Requests\UpdateTopicDocDetail;
use Modules\Topic\Http\Resources\TopicDocDetailsResource;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;
use Spatie\Activitylog\Models\Activity;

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
        $topicDocDetail = $this->topicDocDetailRepo->findById($id);
        $subject_id = $topicDocDetail->id;
        if (!$topicDocDetail) {
            return $this->apiResponse(
                [],
                'Topic doc detail Not Found',
                'error',
                404
            );
        }

        $this->topicDocDetailRepo->delete($id);
        

         // Create the activity log
                Activity::create([
                    'log_name' => 'Topic doc detail deleted',
                    'description' => 'Topic doc detail deleted by ' . auth()->user()->first_name .' '.auth()->user()->last_name,
                    'subject_type' => TopicDocDetail::class,
                    'event' => 'Topic doc detail deleted successfully',
                    'causer_type' => User::class,
                    'subject_id' => $subject_id,
                    'causer_id' => auth()->user()->id,
                ]);
        //end Add logs 
        return $this->apiResponse([], 'Topic doc detail deleted successfully');
    }
}

