<?php

namespace App\Traits;

use App\Models\DeactivatingComment;
use App\Models\User;
use Illuminate\Http\Request;
use Modules\Student\Entities\Student;
use Spatie\Activitylog\Models\Activity;

trait ActivationAndDeactivationProcess
{
    /**
     * @param array $ids
     * @param Request $request
     * @param string $logName
     * @param $subjectType
     * @param string $event
     * @param int $eventType
     * @return void
     */
    private function addActivityLogsAndComments(
        array $ids,
        Request $request,
        string $logName,
        $subjectType,
        string $event,
        int $eventType
    ): void {
        $activityLogs = collect($ids)
            ->unique()
            ->map(function ($id) use (
                $logName,
                $subjectType,
                $event,
                $request
            ) {
                return [
                    'log_name' => $logName,
                    'description' => $request['comment'],
                    'subject_type' => $subjectType,
                    'subject_id' => $id,
                    'event' => $event,
                    'causer_type' => User::class,
                    'causer_id' => auth()->user()->id,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            });

        Activity::query()->insert($activityLogs->toArray());

        $comments = collect($ids)->map(function ($id) use (
            $subjectType,
            $eventType,
            $request
        ) {
            return [
                'comment' => $request['comment'],
                'status' =>
                    $eventType === 0
                        ? DeactivatingComment::DEACTIVE
                        : DeactivatingComment::ACTIVE,
                'created_by' => auth()->user()->id,
                'commentable_type' => $subjectType,
                'commentable_id' => $id,
                'created_at' => now(),
                'updated_at' => now()
            ];
        });

        DeactivatingComment::query()->insert($comments->toArray());
    }
}
