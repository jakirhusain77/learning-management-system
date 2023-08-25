<?php

namespace Modules\CourseBatch\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\CourseBatch\Emails\BatchCSVCompletedMail;
use Modules\CourseBatch\Entities\CourseBatch;
use Carbon\Carbon;

class BatchCSVDownload implements ShouldQueue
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
        protected array $data
    ) {
    }
    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'Batch-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/Batch';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Batch',
            'subject1' => 'Batch CSV Export Started',
            'subject2' => 'Batch CSV Export file Download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Batch Id',
            'Batch Name',
            'Enrolled with this batch',
            'Start Date',
            'Batch Status',
        ]);
        $this->getPackage()->each(function ($batch) use ($handle) {
            fputcsv($handle, [
                $batch->id,
                $batch->batch_date,
                $batch->enrollment_count,
                Carbon::parse($batch->start_date)->toDateString(),
                $batch->status == 1 ? "Active" : "Inactive",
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
        //     new PackageCSVComplitedNotification($this->user, $s3FileUrl)
        // );
        Mail::to($this->user->email)->send(
            new BatchCSVCompletedMail(data: $data)
        );
    }
    /**
     * @return LazyCollection
     */
    private function getPackage(): LazyCollection
    {
        $data = collect($this->data);
        return CourseBatch::query()
            ->withSearchAndFilters($this->request, $data)
            ->select('course_batches.*')
            ->selectRaw('COUNT(enrollments.id) as enrollment_count')
            ->leftJoin('enrollments', 'course_batches.id', '=', 'enrollments.batch_id')
            ->groupBy('course_batches.id')
            ->orderByDesc('course_batches.id')
            ->lazy();
    }
}
