<?php

namespace Modules\CourseBatch\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\CourseBatch\Http\Resources\EdmingleBatchResource;
use Modules\CourseBatch\Repositories\Interfaces\EdmingleBatchRepositoryInterface;
use Spatie\Activitylog\Models\Activity;
use App\Http\Traits\ActivityLog;

class EdmingleBatchController extends Controller
{
    use ActivityLog;
    private EdmingleBatchRepositoryInterface $edmingleBatchRepo;

    public function __construct(
        EdmingleBatchRepositoryInterface $edmingleBatchRepo
    ) {
        $this->edmingleBatchRepo = $edmingleBatchRepo;
    }
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return EdmingleBatchResource::collection(
            $this->edmingleBatchRepo->allWithSearch(
                columns: ['*'],
                relations: ['enrollments'],
                count: $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->edmingleBatchRepo->total_edmingle_batch(),
                'total_batch' => $this->edmingleBatchRepo->total_edmingle_batch(),
                'total_active_batch' => $this->edmingleBatchRepo->total_active_edmingle_batch(),
                'total_deactive_batch' => $this->edmingleBatchRepo->total_deactive_edmingle_batch(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('coursebatch::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        $check = EdmingleBatch::query()
                ->where('course_id', $request->course_id)
                ->where('batch_id', $request->batch_id)
                ->first();
            if ($check) {
                return response()->json([
                    'message' => 'Same Course Batch Already Exists, Please Try With Another Batch',
                    'status' => 'error',
                ], 422);
            }
        $edmingleBatch = new EdmingleBatch();
        $edmingleBatch->batch_id = $request->batch_id;
        $edmingleBatch->course_id = $request->course_id;
        $edmingleBatch->edmingle_batch_id = $request->edmingle_batch_id;
        $edmingleBatch->tutor_id = $request->tutor_id;
        $edmingleBatch->tutor_name = $request->tutor_name;
        $edmingleBatch->edmingle_batch_name = $request->edmingle_batch_name;
        $edmingleBatch->created_by = Auth::user()->id;

        $edmingleBatch->save();

        Activity::create([
            'log_name' => 'EdmingleBatch  creation',
            'description' => 'EdmingleBatch is Stored',
            'subject_type' => EdmingleBatch::class,
            'event' =>  'EdmingleBatch is created',
            'subject_id' => $edmingleBatch->id,
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => null,
        ]);
        return apiResponse([], 'Edmingle Batch Added Successfully');
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('coursebatch::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('coursebatch::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        $edmingleBatch = EdmingleBatch::withTrashed()->find($id);
        if (!$edmingleBatch) {
            return apiResponse([], 'Edmingle Batch not found', 404);
        }
            Activity::create([
            'log_name' => 'EdmingleBatch  Delete',
            'description' => 'EdmingleBatch is Deleted',
            'subject_type' => EdmingleBatch::class,
            'event' =>  'EdmingleBatch is Deleted',
            'subject_id' => $edmingleBatch->id,
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => null,
        ]);
        $edmingleBatch->update(['status' => EdmingleBatch::DEACTIVE]);
        $this->edmingleBatchRepo->delete($edmingleBatch->id);
        return apiResponse([], 'Edmingle Batch deleted successfully');
    }

    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->edmingleBatchRepo->allWithSearchWithOutPaginationCount();
        $ret = [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->edmingleBatchRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->edmingleBatchRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
             $ret =  [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return $ret;
    }

    public function activity($id): mixed
    {
        if (!EdmingleBatch::withTrashed()->find($id)) {
            return apiResponse([], 'EdmingleBatch Not Found', 'error', 404);
        }
        return $this->logOfEdmingleBatch(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }
}
