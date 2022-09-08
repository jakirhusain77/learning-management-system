<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentPackagesResource;
use Modules\StudentFrontendEnrollment\Http\Traits\CourseAssignmentTrait;

class StudentFrontendEnrollmentController extends Controller
{
    use CourseAssignmentTrait;

    /**
     * @return JsonResponse
     */
    public function enrollmentPackageNames(): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->enrollments()
            ->select(['id', 'package_id'])
            ->with([
                'package' => function ($query) {
                    $query->select(['id', 'name'])->withCount('courses');
                }
            ]);

        return response()->json([
            'status' => 'success',
            'data' => EnrollmentPackagesResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->count(),
                'current' => request('page') ?? 1,
                'perPage' => $rows
            ]
        ]);
    }
}
