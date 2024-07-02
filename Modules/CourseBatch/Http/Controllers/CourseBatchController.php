<?php

namespace Modules\CourseBatch\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Traits\ActivationAndDeactivationProcess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseBatch\Http\Requests\StoreRequest;
use Modules\CourseBatch\Http\Requests\UpdateRequest;
use Modules\CourseBatch\Http\Resources\CourseBatchResource;
use Modules\CourseBatch\Http\Resources\SearchCourseBatchResource;
use Modules\CourseBatch\Repositories\Interfaces\CourseBatchesRepositoryInterface;
use Modules\Role\Entities\Role;
use Modules\CourseBatch\Jobs\BatchCSVDownload;

use Spatie\Activitylog\Models\Activity;

class CourseBatchController extends Controller
{
    use ActivationAndDeactivationProcess;

    private CourseBatchesRepositoryInterface $courseBatchesRepo;

    public function __construct(
        CourseBatchesRepositoryInterface $courseBatchesRepo
    ) {
        $this->courseBatchesRepo = $courseBatchesRepo;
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

        return CourseBatchResource::collection(
            $this->courseBatchesRepo->allWithSearch(
                columns: ['*'],
                relations: ['enrollments','edminlgeBatch'],
                count: $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->courseBatchesRepo->total_course_batch(),
                'total_batch' => $this->courseBatchesRepo->total_course_batch(),
                'total_active_batch' => $this->courseBatchesRepo->total_active_course_batch(),
                'total_deactive_batch' => $this->courseBatchesRepo->total_deactive_course_batch(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param StoreRequest $request
     * @return JsonResponse
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $request->request->add(['added_by' => auth()->user()->id]);
        $courseBatch = $this->courseBatchesRepo->create([
            'batch_date' => $request['batch_date'],
            'status' => $request['status'],
            'start_date' => $request['start_date'] ?? null,
            'date_of_compilation' => $request['date_of_compilation'] ?? null,
            'added_by' => $request['added_by']
        ]);
        return $this->apiResponse(
            [
                'course_batch' => CourseBatchResource::make(
                    $this->courseBatchesRepo->findById($courseBatch->id)
                )
            ],
            'Course batch created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateRequest $request, $id): JsonResponse
    {
        if (!($batch = $this->courseBatchesRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Course Batch Not Found',
                'error',
                404
            );
        }

        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->courseBatchesRepo->update($id, [
            'batch_date' => $request['batch_date'],
            'start_date' => $request['start_date'] ?? $batch->start_date,
            'date_of_compilation' =>
                $request['date_of_compilation'] ?? $batch->date_of_compilation,
            'updated_by' => $request['updated_by']
        ]);
        return $this->apiResponse(
            [
                'course_batch' => CourseBatchResource::make(
                    $this->courseBatchesRepo->findById($id)
                )
            ],
            'Course batch updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!($courseBatch = $this->courseBatchesRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Course Batch Not Found',
                'error',
                404
            );
        }
        if ($courseBatch->enrollments()->count() > 0) {
            return $this->apiResponse(
                [],
                'Can not delete Batch because it is associated with enrollments',
                'error',
                422
            );
        }
        $this->courseBatchesRepo->delete($id);
        return $this->apiResponse([], 'Course Batch deleted successfully');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return SearchCourseBatchResource::collection(
            $this->courseBatchesRepo->searchBatches()
        )->additional([
            'meta' => [
                'total' => $this->courseBatchesRepo->searchCourseBatchCount()
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchBatchesWithArray(): JsonResponse
    {
        return apiResponse($this->courseBatchesRepo->searchBatchesWithArray());
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->courseBatchesRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->courseBatchesRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->courseBatchesRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function changeStatus(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'batch_ids' => ['required', 'array'],
            'batch_ids.*' => ['exists:course_batches,id', 'integer'],
            'comment' => ['required', 'string'],
            'status' => ['required', 'in:activate,deactivate']
        ])->validate();

        if ($request['status'] === 'deactivate') {
            CourseBatch::query()
                ->whereIn('id', $request['batch_ids'])
                ->update(['status' => CourseBatch::STATUS_PENDING]);

            // Deactivate Course Batches
            $this->addActivityLogsAndComments(
                $request['batch_ids'],
                $request,
                'batch_activation_and_deactivation',
                CourseBatch::class,
                'batch deactivated',
                0
            );

            return apiResponse(
                [],
                'course batches deactivated successfully',
                statusCode: 200
            );
        }

        CourseBatch::query()
            ->whereIn('id', $request['batch_ids'])
            ->update(['status' => CourseBatch::STATUS_ACTIVE]);

        // Activate Course Batches
        $this->addActivityLogsAndComments(
            $request['batch_ids'],
            $request,
            'batch_activation_and_deactivation',
            CourseBatch::class,
            'batch activated',
            1
        );

        return apiResponse(
            [],
            'course batches activated successfully',
            statusCode: 200
        );
    }

    /**
     * @param CourseBatch $courseBatch
     * @return mixed
     */
    public function activityLogs(CourseBatch $courseBatch): mixed
    {
        $rows = 15;
        $columns = ['*'];
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::forSubject($courseBatch)
            ->with([
                'causer' => function ($query) {
                    $query->select('id', 'full_name');
                }
            ])
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityLogResource::collection(
            $paginator
        )->additional([
            'meta' => [
                'next_page_url' => $paginator->nextPageUrl(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'range' => [
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total()
                ]
            ]
        ]);
    }
    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
            ])->validate();
            BatchCSVDownload::dispatch(
                $request?->user(),
                $request?->all(),
                $data['data'] ?? []
            )->onQueue('default_medium');
            return apiResponse('', 'Batch Csv file exporting started');
    }
}
