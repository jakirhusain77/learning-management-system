<?php

namespace Modules\Result\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FileNotFoundException;
use Modules\Result\Emails\ResultZipDownload;
use Modules\Result\Notifications\ResultZipCompleted;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use ZipArchive;

class ResultZipDownloadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private ResultRepositoryInterface $resultRepo;
    private User $user;

    public function __construct(
        User $user,
        ResultRepositoryInterface $resultRepo
    ) {
        $this->resultRepo = $resultRepo;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws FileNotFoundException
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    public function handle(): void
    {
        $results = $this->resultRepo->resultsForZipDownload();

        $fileName = Str::random(16) . '_' . date('Y-m-d-H-i-s') . '.zip';
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $zip = new ZipArchive();
        $zip->open(storage_path('tmp/' . $fileName), ZipArchive::CREATE);

        foreach ($results as $item) {
            $path = Str::after(
                $item->submitted_file,
                'https://' .
                    env('AWS_BUCKET') .
                    '.s3.' .
                    env('AWS_DEFAULT_REGION') .
                    '.amazonaws.com/'
            );

            try {
                $fileMetaData = Storage::disk('s3')->getMetadata($path);
            } catch (FileNotFoundException $e) {
                continue;
            }

            try {
                $download_file = Storage::disk('s3')->get($path);
            } catch (\Illuminate\Contracts\Filesystem\FileNotFoundException $e) {
                continue;
            }

            $zip->addFromString(
                $item->student->full_name .
                    '/' .
                    $item->assignment_id .
                    '/' .
                    $item->student->full_name .
                    '_' .
                    $item->assignment_id .
                    '_' .
                    $fileMetaData['filename'] .
                    '.' .
                    $fileMetaData['extension'],
                $download_file
            );
        }
        $zip->close();

        $path = storage_path('tmp/' . $fileName);
        Storage::disk('s3')->put($fileName, file_get_contents($path));
        sleep(1);
        $s3Url = Storage::disk('s3')->temporaryUrl(
            $fileName,
            now()->addDays(3)
        );
        unlink($path);

        Mail::to($this->user)->send(new ResultZipDownload($s3Url));
        $this->user->notifyNow(new ResultZipCompleted($this->user, $s3Url));
    }
}
