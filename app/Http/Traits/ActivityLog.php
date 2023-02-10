<?php

namespace App\Http\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Student\Http\Resources\ActivityResource;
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
        return ActivityResponse::collection(
            Activity::query()
                ->where('causer_id', '=', $userId ?? auth()->user()->id)
                ->orderBy('id', 'DESC')
                ->paginate(15, $columns, 'cursor')
        );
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
            ->paginate(15, pageName: 'cursor');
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

    public function logOfStudent($columns = ['*'], $id)
    {
        return ActivityResource::collection(
            Activity::query()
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
                ->paginate(15, $columns, 'cursor')
        );
    }

    public function logOfRole($columns = ['*'], $id)
    {
        return ActivityResource::collection(
            Activity::query()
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
                ->paginate(15, $columns, 'cursor')
        );
    }

    public function logOfCourseCategory($columns = ['*'], $id)
    {
        return ActivityResource::collection(
            Activity::query()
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
                ->paginate(15, $columns, 'cursor')
        );
    }
}
