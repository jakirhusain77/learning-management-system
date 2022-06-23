<?php

namespace App\Http\Traits;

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
                ->where('causer_id', '=', $userId ?? auth()->user()->id)
                ->whereDate('created_at', '=', $date)
                ->paginate(15, $columns)
        );
    }
}
