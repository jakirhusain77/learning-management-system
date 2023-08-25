<?php

namespace Modules\Package\Jobs;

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
use Modules\Package\Emails\PackageCSVCompletedMail;
use Modules\Package\Entities\Package;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Modules\Package\Notifications\PackageCSVComplitedNotification;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;

class PackageCSVDownload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    private PackageRepositoryInterface $packageRepo;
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
        $filename = 'package-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/package';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Package',
            'subject1' => 'Package CSV Export Started',
            'subject2' => 'Package CSV Export file Download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Package Name',
            'No of Enrollments',
            'No of Course',
            'Duration',
        ]);
        $this->getPackage()->each(function ($package) use ($handle) {
            fputcsv($handle, [
                $package->name,
                $package->enrollments->count(),
                $package->courses_count,
                $package->duration_days,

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

        Mail::to($this->user->email)->send(
            new PackageCSVCompletedMail(data: $data)
        );
    }
    /**
     * @return LazyCollection
     */
    private function getPackage(): LazyCollection
    {
        $data = collect($this->data);
        return Package::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', '=', request('search'))
                        ->orWhere('name', 'LIKE', '%' . '%' . request('search') . '%');
                })
            )
            ->with([
                'enrollments' => function ($query) {
                    $query
                        ->select(['id', 'package_id', 'student_id'])
                        ->groupBy('student_id');
                }
            ])
            ->withCount('courses')
            ->latest('id')
            ->lazy();
    }
}
