<?php

namespace Modules\Enrollment\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Student\Entities\Student;
use Illuminate\Support\Facades\Log;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\CourseBatch\Http\Traits\EdmingleBatchTrait;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;

class StudentAddJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, EnrollmentTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected Collection $enrollments, protected  $requestData)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $this->enrollments->each(function ($enrollment) {
            if($enrollment->student_id && $enrollment->batch_id){
                $student = Student::find($enrollment->student_id);
                $studentLmsId = $student->lms_id;
                $edmingleBatchId = EdmingleBatch::where('batch_id', $enrollment->batch_id)->first();
                if($edmingleBatchId){
                   // if doing enrollment active then addStuden else remove student
                    $response =  $this->assignStudentToEdmingleBatch($this->requestData ,$edmingleBatchId->edmingle_batch_id, $enrollment, studentId: $studentLmsId);

                }

            }
        });
    }
}
