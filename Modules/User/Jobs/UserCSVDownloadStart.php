<?php

namespace Modules\User\Jobs;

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

class UserCSVDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected User $user,
        protected array $data
    ){
        
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $filename = 'users-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/users';

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'User Id',
            'full Name',
            'Email',
            'Country Code',
            'Mobile',
            'Status'
        ]);
        
        $this->getUsers()->each(function ($user) use ($handle) {
            fputcsv($handle, [
                $user->id,
                $user->full_name,
                $user->email,
                $user->country_id,
                $user->phone,
                $user->status,
            ]);
        });
        
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Student',
            'subject1' => 'Student CSV Export Started',
            'subject2' => 'Student CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        Mail::to($this->user->email)->send(
            new UserCSVCompleteMail(data: $data)
        );
    }
    
    private function getUsers()
    {
        $data = collect($this->data);
        return User::query()
            ->latest('id');
    }
}
