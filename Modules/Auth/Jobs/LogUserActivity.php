<?php

namespace Modules\Auth\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Spatie\Activitylog\Models\Activity;

class LogUserActivity implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private $user) {}

    public function handle()
    {
        activity()
            ->causedBy($this->user)
            ->performedOn($this->user)
            ->tap(function (Activity $activity) {
                $activity->causer_id = $this->user->id;
            })
            ->log('log in');
    }
} 