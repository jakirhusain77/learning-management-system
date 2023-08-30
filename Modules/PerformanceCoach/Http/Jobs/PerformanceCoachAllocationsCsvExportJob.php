<?php

namespace Modules\PerformanceCoach\Http\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Http\Mail\PerformanceCoachAllocationCSVCompletedMail;
use Modules\PerformanceCoach\Http\Notifications\PerformanceCoachAllocationCsvCompletedNotification;

class PerformanceCoachAllocationsCsvExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected User $user,
        protected array $request,
        protected int $performanceCoachId
    ) {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename =
            'performance-coach-allocation-' .
            time() .
            $this->performanceCoachId .
            '.csv';

        $fileS3Path = 'exports/tmp/performanceCoach/allocation';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Performance Coach',
            'subject2' =>
                'Performance Coach allocation CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Student Name',
            'Email',
            'Phone',
            'Courses',
            'Bootcamps',
            'Packages',
            'Missed',
            'Delayed',
            'Upcoming'
        ]);

        $this->getPerformanceCoachAllocation()->each(function (
            $performanceCoachAllocation
        ) use ($handle) {
            fputcsv($handle, [
                $performanceCoachAllocation->student->full_name,
                $performanceCoachAllocation->student->email,
                $performanceCoachAllocation->student->phone,
                implode(
                    ',',
                    $performanceCoachAllocation->student->enrollments
                        ->whereNull('bootcamp_id')
                        ->whereNull('bootcamp_name')
                        ->whereNull('package_id')
                        ->map(function ($enrollment) {
                            return $enrollment->course->course_name;
                        })
                        ->unique()
                        ->toArray()
                ),
                implode(
                    ',',
                    $performanceCoachAllocation->student->enrollments
                        ->whereNotNull('bootcamp_id')
                        ->whereNotNull('bootcamp_name')
                        ->whereNull('package_id')
                        ->map(function ($enrollment) {
                            return $enrollment->bootcamp_name;
                        })
                        ->unique()
                        ->toArray()
                ),
                implode(
                    ',',
                    $performanceCoachAllocation->student->enrollments
                        ->whereNull('bootcamp_id')
                        ->whereNull('bootcamp_name')
                        ->whereNotNull('package_id')
                        ->map(function ($enrollment) {
                            return $enrollment->package->name;
                        })
                        ->unique()
                        ->toArray()
                ),
                PerformanceCoachCallSchedule::query()
                    ->isPcAndStudentActive(
                        $performanceCoachAllocation->student->id
                    )
                    ->missedCall()
                    ->count(),
                PerformanceCoachCallSchedule::query()
                    ->isPcAndStudentActive(
                        $performanceCoachAllocation->student->id
                    )
                    ->slippedCall()
                    ->count(),
                PerformanceCoachCallSchedule::query()
                    ->isPcAndStudentActive(
                        $performanceCoachAllocation->student->id
                    )
                    ->upcomingCall()
                    ->count()
            ]);
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        // $this->user->notifyNow(
        //     new PerformanceCoachAllocationCsvCompletedNotification(
        //         $s3FileUrl,
        //         $this->user
        //     )
        // );

        // Mail::to($this->user->email)->send(
        //     new PerformanceCoachAllocationCSVCompletedMail(data: $data)
        // );
    }

    /**
     * @return LazyCollection
     */
    private function getPerformanceCoachAllocation(): LazyCollection
    {
        return PerformanceCoachStudents::query()
            ->with([
                'student.enrollments.course',
                'student.enrollments.package'
            ])
            ->searchAndFilter($this->request, $this->performanceCoachId)
            ->orderByDesc('created_at')
            ->lazy(500);
    }
}
