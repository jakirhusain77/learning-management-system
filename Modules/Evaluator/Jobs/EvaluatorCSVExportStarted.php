<?php

namespace Modules\Evaluator\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Modules\Enrollment\Emails\EnrollmentCSVStartedMail;
use Modules\Evaluator\Emails\EvaluatorCSVStartedMail;

class EvaluatorCSVExportStarted implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $user;
    public $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data, User $user)
    {
        $this->user = $user;
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Mail::to($this->user->email)->queue(new EvaluatorCSVStartedMail(data: $this->data));
    }
}
