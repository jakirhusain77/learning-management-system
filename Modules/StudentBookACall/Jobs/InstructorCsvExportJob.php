<?php

namespace Modules\StudentBookACall\Jobs;

use App\Models\User;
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
use Modules\StudentBookACall\Emails\InstructorCSVCompletedMail;
use Modules\StudentBookACall\Notifications\InstructorCsvCompletedNotification;

class InstructorCsvExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'instructors-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/instructor';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Instructor',
            'subject1' => 'Instructor CSV Export Started',
            'subject2' => 'Instructor CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Instructor Name',
            'Email',
            'Phone Number',
            'Events Count'
        ]);

        $this->getPerformanceCoaches()->each(function ($instructor) use (
            $handle
        ) {
            fputcsv($handle, [
                $instructor->full_name,
                $instructor->email,
                $instructor->phone ?? '', // Handle cases where phone number is null
                $instructor->events->count(),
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

        // Notify user
        $this->user->notifyNow(
            new InstructorCsvCompletedNotification($s3FileUrl, $this->user)
        );

        Mail::to($this->user->email)->send(
            new InstructorCSVCompletedMail($data)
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
                fn (Builder $builder) => $builder->where(function ($query) {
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

            ->with('roles')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'instructor');
            })
            ->latest('id')
            ->lazy();
    }
}
