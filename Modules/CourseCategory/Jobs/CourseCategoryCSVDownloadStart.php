<?php

namespace Modules\CourseCategory\Jobs;

use Modules\User\Emails\UserCSVCompleteMail;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\LazyCollection;
use Modules\CourseCategoryCriteria\Http\Resources\CourseCategoryCriteriaResourse;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategory\Emails\CourseCategoryCSVCompletedMail;
use Modules\CourseCategory\Repositories\Classes\CourseCategoryRepository;

class CourseCategoryCSVDownloadStart implements ShouldQueue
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
        $filename = 'coursecategories-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/coursecategories';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'CourseCategory',
            'subject1' => 'CourseCategory CSV Export Started',
            'subject2' => 'CourseCategory CSV Export file Download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Category Name',
            'Total Courses',
            'Criteria',
            'Status'
        ]);
        $this->getCourses()->each(function ($course) use ($handle) {
            $total_courses = $course->courses()?->count();
            $criteria = CourseCategoryCriteriaResourse::make($course->criteria)->toArray(null);
            fputcsv($handle, [
                $course->category_name,
                $total_courses,
                ($criteria) ? 'yes' : 'no',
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
            new CourseCategoryCSVCompletedMail(data: $data)
        );
    }
    /**
     * @return LazyCollection
     */
    private function getCourses()
    {
        // $courseCategoryRepo = app()->make(CourseCategoryRepository::class);
        // return  $courseCategoryRepo->allWithSearch(['*'], ['courses']);
        $data = collect($this->data);
        return CourseCategory::query()
            ->withSearchAndFilters($this->request, $data)
            // ->with(['weekdayAvailability.weekDay', 'weekdayAvailability.range'])
            ->latest('id')
            ->lazy();
    }
}
