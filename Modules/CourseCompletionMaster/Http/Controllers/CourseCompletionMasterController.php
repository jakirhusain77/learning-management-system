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
        return CourseCompletionMasterResource::collection(
            $this->courseCompletionMasterRepo->allWithSearch(
                ['*'],
                [
                    'student',
                    'course',
                    'batch',
                    
                ],
                request()?->has('rows') ? request('rows') : 15
            )
        )->additional([
            'meta' => [
                'total' => $this->courseCompletionMasterRepo->allWithSearchTotal()
            ]
        ]);
    }
}
