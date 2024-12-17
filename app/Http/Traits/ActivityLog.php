<?php

namespace App\Http\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Student\Http\Resources\ActivityResource;
use Modules\StudentDashboardManagement\Http\Resources\StudentActivityResource;
use Modules\User\Http\Resources\ActivityResponse;
use Spatie\Activitylog\Models\Activity;
use function activity;

trait ActivityLog
{
    /**
     * @param $on
     * @param $causedBy
     * @param $log
     * @return void
     */
    public function log($on, $causedBy, $log): void
    {
        activity()
            ->performedOn($on)
            ->causedBy($causedBy)
            ->log('User created');
    }

    public function logListOfAuthUser($columns = ['*'], $userId = null)
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where('causer_id', '=', $userId ?? auth()->user()->id)
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResponse::collection(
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

    /**
     * @param $id
     * @param array $columns
     * @return AnonymousResourceCollection
     */
    public function logListOfUser(
        $id,
        array $columns = ['*']
    ): AnonymousResourceCollection {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $date = request('historical_date') ?? date('Y-m-d');
        $paginator = Activity::query()
            ->whereDate('created_at', '=', $date)
            ->where(function (Builder $builder) use ($id) {
                $builder
                    ->whereMorphRelation(
                        'causer',
                        User::class,
                        'causer_id',
                        $id
                    )
                    ->orWhereMorphRelation(
                        'subject',
                        User::class,
                        'subject_id',
                        $id
                    );
            })
            ->latest('id')
            ->with([
                'causer' => function ($query) {
                    $query->select('id', 'full_name');
                }
            ])
            ->orderBy('id', 'DESC')
            ->paginate($rows, pageName: 'cursor');
        return ActivityResponse::customCollection($paginator, $id)->additional([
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

    public function logOfStudent($id,$columns = ['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query
                    ->where(function ($query) use ($id) {
                        $query
                            ->where('causer_id', '=', $id)
                            ->where(
                                'causer_type',
                                '=',
                                'Modules\Student\Entities\Student'
                            );
                    })
                    ->orWhere(function ($query) use ($id) {
                        $query
                            ->where('subject_id', '=', $id)
                            ->where(
                                'subject_type',
                                '=',
                                'Modules\Student\Entities\Student'
                            );
                    });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection($paginator)->additional([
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

    public function logOfRole($id,$columns = ['*'] )
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\Role\Entities\Role'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfCourseCategory($id,$columns = ['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\CourseCategory\Entities\CourseCategory'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfEnrollment($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\Enrollment\Entities\Enrollment'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfJourneyStep($id, $columns=['*'])
    {
        {
            $rows = 15;
            if (request()?->has('rows')) {
                $rows = (int) request('rows');
            }
            $paginator = Activity::query()
                ->where(function ($query) use ($id) {
                    $query->where(function ($query) use ($id) {
                        $query
                            ->where('subject_id', '=', $id)
                            ->where(
                                'subject_type',
                                '=',
                                'Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping'
                            );
                    });
                })
                ->orderBy('id', 'DESC')
                ->paginate($rows, $columns, 'cursor');
            return StudentActivityResource::collection(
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

    }

    public function logOfPackage($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\Package\Entities\Package'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfCourse($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\Course\Entities\Course'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfBookMaster($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\BookMaster\Entities\Book'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfBootcampBookMaster($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\Bootcamp\Entities\BootcampBook'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfAssignment($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\Assignment\Entities\Assignment'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfResult($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\Result\Entities\Result'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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

    public function logOfEdmingleBatch($id,$columns=['*'])
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $paginator = Activity::query()
            ->where(function ($query) use ($id) {
                $query->where(function ($query) use ($id) {
                    $query
                        ->where('subject_id', '=', $id)
                        ->where(
                            'subject_type',
                            '=',
                            'Modules\CourseBatch\Entities\EdmingleBatch'
                        );
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate($rows, $columns, 'cursor');
        return ActivityResource::collection(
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
}
