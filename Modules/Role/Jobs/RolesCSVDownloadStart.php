<?php

namespace Modules\Role\Jobs;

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
use Modules\Role\Emails\RolesCSVCompletedMail;
use Modules\Role\Entities\Role;
use Carbon\Carbon;
use Modules\Role\Notifications\RolesCSVCompletedNotification;

class RolesCSVDownloadStart implements ShouldQueue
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
        $filename = 'roles-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/roles';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Role',
            'subject1' => 'Role CSV Export Started',
            'subject2' => 'Role CSV Export file Download',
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
            'Number of User',
            'Status',
            
        ]);

        $this->getRoles()->each(function ($role) use ($handle) {
            
            fputcsv($handle, [
                 $role->name,
                 $role->users?->count(),
                ($role->status == 1) ? 'Active' : 'Deactive',
                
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

        $this->user->notifyNow(
            new RolesCSVCompletedNotification($this->user, $s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new RolesCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getRoles(): LazyCollection
    {
    
        $data = collect($this->data);
        return Role::query()
            ->withSearchAndFilters($this->request, $data)
            // ->with(['weekdayAvailability.weekDay', 'weekdayAvailability.range'])
            ->latest('id')
            ->lazy();
    }
}
