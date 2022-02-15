<?php

namespace Modules\Assignment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Assignment\Http\Requests\StoreAssignmentRequest;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use Throwable;

class AssignmentController extends Controller
{
    private AssignmentRepositoryInterface $assignmentRepo;
    private TopicRepositoryInterface $topicRepository;
    private TopicDocDetailRepositoryInterface $topicDocDetailRepo;

    public function __construct(
        AssignmentRepositoryInterface $assignmentRepo,
        TopicRepositoryInterface $topicRepository,
        TopicDocDetailRepositoryInterface $topicDocDetailRepo
    ) {
        $this->assignmentRepo = $assignmentRepo;
        $this->topicRepository = $topicRepository;
        $this->topicDocDetailRepo = $topicDocDetailRepo;
    }

    public function index()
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
}
