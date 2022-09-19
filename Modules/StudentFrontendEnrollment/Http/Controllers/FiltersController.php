<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentFrontendEnrollment\Http\Resources\PackageListForFilterResource;

class FiltersController extends Controller
{
    public function package(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => PackageListForFilterResource::collection(
                auth('student')
                    ->user()
                    ?->enrollments()
                    ->where('status', '!=', Enrollment::PENDING)
                    ->whereNotNull('package_id')
                    ->when(
                        !is_null(request('packageId')),
                        fn(Builder $builder) => $builder->where(
                            'package_id',
                            request('packageId')
                        )
                    )
                    ->with([
                        'package' => function ($query) {
                            $query->select(['id', 'name']);
                        }
                    ])
                    ->groupBy(['package_id'])
                    ->get(['package_id'])
            )
        ]);
    }
}
