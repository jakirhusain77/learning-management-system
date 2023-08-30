<?php

namespace Modules\Course\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\User;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\Course\Emails\AssignmentLibraryCSVCompleteMail;
use Illuminate\Support\LazyCollection;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Classes\CourseRepository;

class AssignmentLibraryCSVDownload implements ShouldQueue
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
        $filename = 'AssignmentLibrary-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/Assignment-library';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Assignment-library',
            'subject1' => 'Assignment library CSV Export Started',
            'subject2' => 'Assignment library CSV Export file Download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Course_name',
            'Duration',
            'Number of assignments',
            'Status'
        ]);
        $this->getCourses()->each(function ($course) use ($handle) {
            fputcsv($handle, [
                $course->course_name,
                $course->duration_days,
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
            new AssignmentLibraryCSVCompleteMail(data: $data)
        );
    }
    /**
     * @return LazyCollection
     */
    private function getCourses()
    {
        $data = collect($this->data);
        return Course::query()
            ->withSearchAndFiltersAssignments($this->request, $data)
            ->with(['assignments' => function ($query) {
                return $query
                    ->select('topic_id', 'course_id')
                    ->groupBy('topic_id', 'course_id');
            }])
            ->latest('id')
            ->lazy();
    }
}
