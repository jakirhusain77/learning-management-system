<?php

namespace Modules\Student\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Illuminate\Support\Facades\Log;

class DeactivateStudentEdmingleBatches implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, EnrollmentTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected  $request)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            Enrollment::whereIn('student_id', $this->request['student_ids'])
                ->with(['edmingleBatch', 'student' => function ($query) {
                    $query->select('id', 'lms_id');
                }])
                ->get()
                ->each(function ($enrollment) {
                    $edmingleBatch = $enrollment->edmingleBatch;

                    if ($edmingleBatch) {
                        $response = $this->removeStudentToEdmingleBatch($edmingleBatch->edmingle_batch_id, $enrollment->student->lms_id);
                    }
                });
        } catch (\Exception $e) {
            Log::error('An error occurred in the DeactivateStudentEdmingleBatches job: ' . $e->getMessage());
        }
    }
}
