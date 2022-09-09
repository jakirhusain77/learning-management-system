<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentBootcampResource;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentPackagesResource;
use Modules\StudentFrontendEnrollment\Http\Resources\PackageEnrollmentsResource;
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
            ->where('type', '=', Enrollment::PACKAGE_ENROLLMENT)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->orWhereRelation(
                            'package',
                            'id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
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

    /**
     * @param Package $package
     * @return JsonResponse
     */
    public function packageEnrollments(Package $package): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->enrollments()
            ->where('type', '=', Enrollment::PACKAGE_ENROLLMENT)
            ->where('package_id', '=', $package->id)
            ->with(['course', 'batch'])
            ->withSum(
                'studentAssignments as total_exercises',
                'number_of_exercises'
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'enrollment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            );

        return response()->json([
            'status' => 'success',
            'data' => PackageEnrollmentsResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->count(),
                'current' => request('page') ?? 1,
                'perPage' => $rows,
                'packageName' => $package->name
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function enrollmentBootcampNames(): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->enrollments()
            ->where('type', '=', Enrollment::BOOTCAMP_ENROLLMENT)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'bootcamp_id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'bootcamp_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->select(['id', 'bootcamp_id', 'bootcamp_name', 'student_id'])
            ->groupBy(['bootcamp_id']);

        return response()->json([
            'status' => 'success',
            'data' => EnrollmentBootcampResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->get()->count(),
                'current' => request('page') ?? 1,
                'perPage' => $rows
            ]
        ]);
    }
}
