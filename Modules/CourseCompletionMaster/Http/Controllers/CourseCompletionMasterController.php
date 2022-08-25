<?php

namespace Modules\CourseCompletionMaster\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\CourseCompletionMaster\Http\Resources\CourseCompletionMasterResource;
use Modules\CourseCompletionMaster\Http\Traits\CourseCompletionMasterTrait;

class CourseCompletionMasterController extends Controller
{
    use CourseCompletionMasterTrait;

    /**
     * @return mixed
     */
    public function index(): mixed
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return CourseCompletionMasterResource::collection(
            $this->courseCompletionMasterRepo->allWithSearch(
                ['*'],
                [
                    'student',
                    'course',
                    'batch',
                    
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
