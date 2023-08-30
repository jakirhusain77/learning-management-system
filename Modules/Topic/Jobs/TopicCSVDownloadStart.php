<?php

namespace Modules\Topic\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Topic\Emails\TopicCSVCompleteMail;
use Modules\Topic\Entities\Topic;
use Modules\Topic\Notifications\TopicCSVCompleteNotification;

class TopicCSVDownloadStart implements ShouldQueue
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
    )
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $filename = 'topics-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/topic';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Topic',
            'subject1' => 'Topic CSV Export Started',
            'subject2' => 'Topic CSV export file download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');
        
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Title'
        ]);

        $this->getTopic()->each(function ($topic) use ($handle) {

            fputcsv($handle, [
                $topic->title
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
            new TopicCSVCompleteNotification($this->user, $s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new TopicCSVCompleteMail(data: $data)
        );
    }

    public function getTopic(){
        $data = collect($this->data);
        
        return Topic::query()
            ->withSearchAndFilters($this->request, $data)
            ->latest('id')
            ->lazy();
    }
}
