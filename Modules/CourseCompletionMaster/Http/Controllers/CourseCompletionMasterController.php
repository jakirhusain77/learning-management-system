<?php

namespace Modules\CourseCompletionMaster\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\CourseCompletionMaster\Http\Resources\CourseCompletionMasterResource;
use Modules\CourseCompletionMaster\Http\Traits\CourseCompletionMasterTrait;

class CourseCompletionMasterController extends Controller
{
    use CourseCompletionMasterTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return CourseCompletionMasterResource::collection(
            $this->courseCompletionMasterRepo->allWithSearch(
                ['*'],
                ['student', 'course', 'batch',
                 'edmingleBatch' => function($query) {
                    $query->select(['id', 'edmingle_batch_name']);
                 }
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->courseCompletionMasterRepo->allWithSearchTotal(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }
}
