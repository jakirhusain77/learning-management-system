<?php

namespace Modules\CourseBatch\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\CourseBatch\Http\Resources\EdmingleBatchResource;
use Modules\CourseBatch\Repositories\Interfaces\EdmingleBatchRepositoryInterface;

class EdmingleBatchController extends Controller
{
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
                relations: ['enrollments','edminlgeBatch'],
                count: $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->edmingleBatchRepo->total_edmingle_batch(),
                'total_batch' => $this->edmingleBatchRepo->total_edmingle_batch(),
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
        //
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
        //
    }

    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->edmingleBatchRepo->allWithSearchWithOutPaginationCount();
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
}
