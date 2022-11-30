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
        User                      $user,
        ResultRepositoryInterface $resultRepo
    )
    {
        $this->resultRepo = $resultRepo;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $results = $this->resultRepo->resultsForZipDownload();

        $fileName = Str::random(16) . '_' . date('Y-m-d-H-i-s') . '.zip';
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $zip = new ZipArchive();
        $zip->open(storage_path("tmp/" . $fileName), ZipArchive::CREATE);

        foreach ($results as $item) {

            $download_file = Http::get($item->submitted_file)->body();
            $zip->addFromString(
                $item->student->full_name .
                '/' .
                $item->student_assignment->id .
                '/' .
                Str::afterLast($item->submitted_file, '/'),
                $download_file
            );
        }
        $zip->close();

        $path = storage_path("tmp/" . $fileName);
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
