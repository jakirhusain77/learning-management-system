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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Modules\User\Notifications\UserCSVCompleteNotification;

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
        protected array $request,
        protected array $data
    ) {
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

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'User',
            'subject1' => 'User CSV Export Started',
            'subject2' => 'User CSV Export file Download',
            'file_name' => $filename
        ];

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
            'Status',
            'Roles'
        ]);

        $this->getUsers()->each(function ($user) use ($handle) {
            $roleNames = $user->roles->pluck('name')->implode(', ');

            fputcsv($handle, [
                $user->id,
                $user->full_name,
                $user->email,
                $user->country_id,
                $user->phone,
                ($user->status == 1) ? 'Active' : 'Inactive',
                $roleNames,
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
            new UserCSVCompleteNotification($this->user, $s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new UserCSVCompleteMail(data: $data)
        );
    }

    private function getUsers()
    {
        $data = collect($this->data);

        return User::query()
        ->withSearchAndFilters($this->request, $data)
        ->latest('id')
        ->lazy();

        // $sqlQuery = $abc->Sqlget(); // Get the SQL query without executing it

        // Log::info("SQL Query: " . $sqlQuery);
        
        // // Optionally, you can also log the bindings
        // Log::info("Bindings: " . json_encode($abc->getBindings()));
    
        // dd($this->request, $data);
    }
}
