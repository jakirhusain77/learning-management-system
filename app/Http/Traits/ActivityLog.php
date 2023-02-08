<?php

namespace App\Http\Traits;

use Modules\Student\Entities\Student;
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
                ->paginate(15, $columns)
        );
    }

    public function logListOfUser($columns = ['*'], $id)
    {
        $date = request('historical_date') ?? date('Y-m-d');
        return ActivityResponse::collection(
            Activity::query()
                ->where('causer_id', '=', $id)
                ->whereDate('created_at', '=', $date)
                ->paginate(15, $columns)
        );
    }

    public function logOfStudent($columns=['*'], $id)
    {
        return ActivityResource::collection(
            Activity::query()
                ->where(function ($query) use($id){
                    $query
                        ->where(function ($query) use($id){
                            $query->where('causer_id', '=', $id)
                                ->where('causer_type', '=', 'Modules\Student\Entities\Student');
                        })
                        ->orWhere(function($query) use($id){
                            $query->where('subject_id', '=', $id)
                                ->where('subject_type', '=', 'Modules\Student\Entities\Student');
                        });
                })
                ->paginate(15, $columns)
        );
    }

    public function logOfRole($columns=['*'], $id)
    {
        return ActivityResource::collection(
            Activity::query()
                ->where(function ($query) use($id){
                    $query
                        ->where(function($query) use($id){
                            $query->where('subject_id', '=', $id)
                                ->where('subject_type', '=', 'Modules\Role\Entities\Role');
                        });
                })
                ->paginate(15, $columns)
        );
    }

    public function logOfCourseCategory($columns=['*'], $id)
    {
        return ActivityResource::collection(
            Activity::query()
                ->where(function ($query) use($id){
                    $query
                        ->where(function($query) use($id){
                            $query->where('subject_id', '=', $id)
                                ->where('subject_type', '=', 'Modules\CourseCategory\Entities\CourseCategory');
                        });
                })
                ->paginate(15, $columns)
        );
    }
}
