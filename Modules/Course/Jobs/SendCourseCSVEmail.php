<?php

namespace Modules\Course\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\User;
use Modules\Course\Emails\CourseCSVCompletedMail;
use Modules\CourseCategory\Entities\CourseCategory;
use Illuminate\Support\LazyCollection;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Classes\CourseRepository;

class SendCourseCSVEmail implements ShouldQueue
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
        $filename = 'courses-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/courses';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Course',
            'subject1' => 'Course CSV Export Started',
            'subject2' => 'Course CSV Export file Download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Id',
            'Course_name',
            'Course category',
            'Duration',
            'Status'
        ]);
        $this->getCourses()->each(function ($course) use ($handle) {
            fputcsv($handle, [
                $course->id,
                $course->course_name,
                $course->course_category_id,
                $course->duration_days,
                ($course->status == 1) ? 'Active' : 'Deactive',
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
            new CourseCSVCompletedMail(data: $data)
        );
    }
    /**
     * @return LazyCollection
     */
    private function getCourses(): LazyCollection
    {
        $courseRepo = app()->make(CourseRepository::class);
        return  $courseRepo->allWithSearch(['*'], [
            'evaluators.user',
            'mentors.user',
            'category',
            'defaultEvaluator',
            'defaultWritingEvaluator',
            'creator',
            'updater',
            'freelancer',
            'placement',
            'studentWritingCoach',
            'studentCoach',
            'criteria'
        ]);
        // $data = collect($this->data);
        // return Course::query()
        //     // ->withSearchAndFilters($this->request, $data)
        //     // ->with(['weekdayAvailability.weekDay', 'weekdayAvailability.range'])
        //     ->latest('id')
        //     ->lazy();
    }
}
