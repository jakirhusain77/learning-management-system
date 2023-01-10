<?php

namespace Modules\PerformanceCoach\Http\Jobs;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Notifications\EnrollmentCsvCompletedNotification;
use Modules\PerformanceCoach\Http\Mail\PerformanceCoachCSVCompletedMail;
use Modules\PerformanceCoach\Http\Notifications\PerformanceCoachCsvCompletedNotification;

class PerformanceCoachCsvExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'performance-coach-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/performanceCoach';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Performance Coach',
            'subject1' => 'Performance Coach CSV Export Started',
            'subject2' => 'Performance Coach CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'PC Name',
            'Student Name',
            'Student Email',
            'Student Phone',
            'Course tenure'
        ]);

        $this->getPerformanceCoaches()->each(function ($performanceCoach) use (
            $handle
        ) {
            fputcsv($handle, [$performanceCoach->full_name]);

            foreach ($performanceCoach->pcAllocatedStudents as $student) {
                fputcsv($handle, [
                    '',
                    $student->full_name,
                    $student->email,
                    $student->phone,
                    Carbon::make(
                        $student->performanceCoach->first_batch_starting_date
                    )?->format('dS M,Y') .
                    ' - ' .
                    Carbon::make(
                        $student->performanceCoach->longest_batch_end_date
                    )?->format('dS M,Y')
                ]);
            }
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new PerformanceCoachCsvCompletedNotification(
                $s3FileUrl,
                $this->user
            )
        );

        Mail::to($this->user->email)->send(
            new PerformanceCoachCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getPerformanceCoaches(): LazyCollection
    {
        return User::query()
            ->where('status', '!=', User::USER_DISABLED)
            ->when(
                Arr::has($this->request, 'search'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'full_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'id',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'phone',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        );
                })
            )
            ->with(['pcAllocatedStudents.performanceCoach'])
            ->with('roles')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'Performance Coach');
            })
            ->latest('id')
            ->lazy();
    }
}
