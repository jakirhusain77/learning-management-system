<?php

namespace Modules\Course\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Course\Emails\BootcampMailDownloadStart;
use Modules\Course\Entities\Course;

class BootcampCSVDownloadStart implements ShouldQueue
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
    ){
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $filename = 'BootcampCourse-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/bootcamp-course';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'bootcamp-course',
            'subject1' => 'Bootcamp course CSV Export Started',
            'subject2' => 'Bootcamp course CSV export file download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Course',
            'Added Date',
            'Number of assignments',
            'Status'
        ]);
        $this->getCourses()->each(function ($course) use ($handle) {
            fputcsv($handle, [
                $course->course_name,
                $course->created_at->format('j M, Y h:i A'), 
                count($course->assignments),
                ($course->status == 1) ? 'Active' : 'Inactive',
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
        //     new RolesCSVCompletedNotification($this->user, $s3FileUrl)
        // );

        Mail::to($this->user->email)->send(
            new BootcampMailDownloadStart(data: $data)
        );
    }

    private function getCourses()
    {
        $data = collect($this->data);
        return Course::query()
            ->where('course_type',Course::BOOTCAMP_COURSE)
            ->withSearchAndFiltersBootcamp($this->request, $data)
            ->latest('id')
            ->lazy();
    }
}
