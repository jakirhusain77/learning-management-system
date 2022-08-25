<?php

namespace Modules\StudentResults\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentResults\Http\Traits\StudentResultsTrait;
use Modules\Student\Http\Controllers\StudentController;
use Modules\StudentResults\Http\Resources\StudentResultResource;
use Modules\StudentResults\Repositories\Interfaces\StudentResultsRepositoryInterface;

class StudentResultsController extends Controller
{
    use StudentResultsTrait;

    private StudentResultsRepositoryInterface $studentResultRepo;

    public function __construct(
        StudentResultsRepositoryInterface $studentResultRepo
    ) {
        $this->studentResultRepo = $studentResultRepo;
    }

    /**
     * @param Enrollment $enrollment
     * @return mixed
     */
    public function index(Enrollment $enrollment): mixed
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return StudentResultResource::collection(
            $this->studentResultRepo->allWithSearch(
                $enrollment->id
            )
        )->additional([
            'meta' => [
                'course' => [
                    'id' => $enrollment->course->id,
                    'course_name' => $enrollment->course->course_name,
                ],
                'batch' => [
                    'id' => $enrollment->batch?->id,
                    'batch_name' => $enrollment->batch?->batch_date,
                ],
                'assignment_meta' => app(StudentController::class)->course_package_meta($enrollment, $rows),
                'range' => $this->calculateRangeForCursor($rows, $enrollment->id),
                'total' => $this->studentResultRepo->allWithSearchWithOutPaginationCount($enrollment->id)
            ]
        ]);
    }
}
