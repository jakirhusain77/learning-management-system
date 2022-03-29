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
            if (!empty($request->tags)) {
                foreach ($request->tags as $tag) {
                    $assignment->tags()->attach($tag['id'], []);
                }
            }
            return $assignment;
        });

        return $this->apiResponse(
            [
                'assignment' => AssignmentResource::make(
                    $this->assignmentRepo->findById($assignment->id)
                )
            ],
            'Assignment created successfully',
            statusCode: 201
        );
    }

    public function show()
    {
    }

    /**
     * @param UpdateAssignmentRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateAssignmentRequest $request, $id): JsonResponse
    {
        if (!$this->assignmentRepo->findById($id)) {
            return $this->apiResponse([], 'Assignment Not Found', 'error', 404);
        }
        $previousAssignment = $this->assignmentRepo->findById($id);
        $request->request->add(['updated_by' => auth()->user()->id]);
        DB::transaction(function () use ($id, $request, $previousAssignment) {
            $this->topicRepository->update($previousAssignment->topic_id, [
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
                $allDocDetails = $this->topicDocDetailRepo->allWithSpecificTopicWithOutPagination(
                    $previousAssignment->topic_id,
                    ['id']
                );
                foreach ($allDocDetails as $docDetail) {
                    $this->topicDocDetailRepo->delete($docDetail->id);
                }
                foreach ($request->topic_content as $docDetail) {
                    $this->topicDocDetailRepo->create([
                        'topic_id' => $previousAssignment->topic_id,
                        'title' => $docDetail['title'],
                        'link' => $docDetail['link'],
                        'note' => $docDetail['link'],
                        'created_by' => auth()->user()->id,
                        'updated_by' => auth()->user()->id
                    ]);
                }

                if (!empty($request->tags) && !is_null($request->tags[0])) {
                    $tags = collect($request->tags);
                    $previousAssignment
                        ->tags()
                        ->sync($tags->pluck('id')->toArray());
                }
            }
        });

        return $this->apiResponse(
            [
                'assignment' => AssignmentResource::make(
                    $this->assignmentRepo->findById($id)
                )
            ],
            'Assignment updated successfully'
        );
    }
}
