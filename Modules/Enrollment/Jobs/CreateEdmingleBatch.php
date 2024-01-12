<?php

namespace Modules\Enrollment\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;

class CreateEdmingleBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use EnrollmentTrait;


    public function __construct(protected $request,protected $enrollmentRepo)
    {
        $this->request = $request;
        $this->enrollmentRepo = $enrollmentRepo;

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        try {


                $uniqueCourseIds = Enrollment::selectRaw('MAX(id) as max_id, course_id')
                    ->whereIn('id', $this->request['enrollment_ids'])
                    ->groupBy('course_id')
                    ->get()
                    ->toArray();

                $courseIds = array_column($uniqueCourseIds, 'course_id');

                $coureEdmingleIds = Course::whereIn('id', $courseIds)
                    ->select('id', 'edmingle_id')
                    ->get();

                // Iterate through each $edmingleId
                foreach ($coureEdmingleIds as $edmingleId) {
                    // Find one enrollment with the corresponding unique course_id
                    $enrollment = Enrollment::whereIn('id', function ($query) use ($edmingleId) {
                        $query->select('id')
                            ->from('enrollments')
                            ->whereIn('id', $this->request['enrollment_ids'])
                            ->groupBy('course_id')
                            ->havingRaw('MAX(id) = MAX(id)')
                            ->where('course_id', '=', $edmingleId->id);
                    })->first();

                    if ($enrollment) {
                        $response = $this->createEdmingleBatch($this->request, $enrollment, edminglId: $edmingleId->edmingle_id);
                        // Handle the response as needed
                    }
                }
            }catch (\Exception $e) {
                log::error('An error occurred: ' . $e->getMessage());
            }
        }
}
