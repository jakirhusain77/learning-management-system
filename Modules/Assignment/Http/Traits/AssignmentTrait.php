<?php

namespace Modules\Assignment\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\Assignment\Http\Controllers\AssignmentController;
use Modules\Assignment\Http\Requests\DeactivateMultipleRequest;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;

trait AssignmentTrait
{
    private AssignmentRepositoryInterface $assignmentRepo;
    private TopicRepositoryInterface $topicRepository;
    private TopicDocDetailRepositoryInterface $topicDocDetailRepo;
    private TagRepositoryInterface $tagRepo;

    public function __construct(
        AssignmentRepositoryInterface $assignmentRepo,
        TopicRepositoryInterface $topicRepository,
        TopicDocDetailRepositoryInterface $topicDocDetailRepo,
        TagRepositoryInterface $tagRepo
    ) {
        $this->assignmentRepo = $assignmentRepo;
        $this->topicRepository = $topicRepository;
        $this->topicDocDetailRepo = $topicDocDetailRepo;
        $this->tagRepo = $tagRepo;
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    public function attachTags($request, $assignment): void
    {
        if ($request->has('tags')) {
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::ASSIGNMENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $assignment->tags()->attach($newTag->id, []);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $assignment->tags()->attach($tag->id, []);
                }
            }
        }
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    public function syncTags($request, $assignment): void
    {
        if ($request->has('tags')) {
            $tagIds = collect([]);
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::ASSIGNMENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $tagIds->push($newTag->id);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $tagIds->push($tag->id);
                }
            }
            $assignment->tags()->sync($tagIds->all());
        }
    }

    /**
     * @param DeactivateMultipleRequest $request
     * @return JsonResponse
     */
    public function deactivateMultiple(
        DeactivateMultipleRequest $request
    ): JsonResponse {
        $this->assignmentRepo->deactivateMultiple($request->ids);
        return apiResponse([], 'Assignments deleted successfully');
    }
}
