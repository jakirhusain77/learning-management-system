<?php

namespace Modules\Assignment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Assignment\Http\Requests\StoreAssignmentRequest;
use Modules\Assignment\Http\Requests\UpdateAssignmentRequest;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use Throwable;

class AssignmentController extends Controller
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
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return AssignmentResource::collection($this->assignmentRepo->all());
    }

    /**
     * @param StoreAssignmentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $assignment = DB::transaction(function () use ($request) {
            $topic = $this->topicRepository->create([
                'title' => $request->assignment_topic,
                'created_by' => $request->created_by
            ]);
            $request->request->add([
                'topic_id' => $topic->id,
                'assignment_code' => 'AL-' . $request->course_id
            ]);
            $assignment = $this->assignmentRepo->create(
                $request->only([
                    'course_id',
                    'assignment_code',
                    'assignment_type',
                    'topic_id',
                    'assignment_download_file',
                    'plagiarism',
                    'word_count',
                    'ref_assignment_no',
                    'status',
                    'package_id',
                    'created_by'
                ])
            );
            if (!empty($request->topic_content)) {
                foreach ($request->topic_content as $docDetail) {
                    $this->topicDocDetailRepo->create([
                        'topic_id' => $topic->id,
                        'title' => $docDetail['title'],
                        'link' => $docDetail['link'] ?? null,
                        'note' => $docDetail['link'] ?? null,
                        'created_by' => auth()->user()->id
                    ]);
                }
            }
            $this->attachTags($request, $assignment);

            return $assignment;
        });

        return $this->apiResponse(
            [
                'assignment' => AssignmentResource::make($assignment->fresh())
            ],
            'Assignment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    private function attachTags($request, $assignment): void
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
     * @param UpdateAssignmentRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateAssignmentRequest $request, $id): JsonResponse
    {
        if (!($assignment = $this->assignmentRepo->findById($id))) {
            return $this->apiResponse([], 'Assignment Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        DB::transaction(function () use ($id, $request, $assignment) {
            $this->topicRepository->update($assignment->topic_id, [
                'title' => $request->assignment_topic,
                'updated_by' => $request->updated_by
            ]);
            $this->assignmentRepo->update(
                $id,
                $request->only([
                    'assignment_download_file',
                    'assignment_type',
                    'plagiarism',
                    'word_count',
                    'ref_assignment_no',
                    'status',
                    'updated_by'
                ])
            );
            if ($request->has('topic_content')) {
                $this->topicDocDetailRepo->deleteAllRecordsWithId(
                    $assignment->topic_id
                );
                foreach ($request->topic_content as $docDetail) {
                    $this->topicDocDetailRepo->create([
                        'topic_id' => $assignment->topic_id,
                        'title' => $docDetail['title'],
                        'link' => $docDetail['link'],
                        'note' => $docDetail['link'],
                        'created_by' => auth()->user()->id,
                        'updated_by' => auth()->user()->id
                    ]);
                }
            }
            $this->syncTags($request, $assignment);
        });

        return $this->apiResponse(
            [
                'assignment' => AssignmentResource::make($assignment->fresh())
            ],
            'Assignment updated successfully'
        );
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    private function syncTags($request, $assignment): void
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
}
