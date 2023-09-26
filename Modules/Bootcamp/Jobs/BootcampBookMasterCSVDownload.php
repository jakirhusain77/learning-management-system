<?php

namespace Modules\Bootcamp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\User;
use Modules\Bootcamp\Entities\BootcampBook;
use Modules\Bootcamp\Emails\BootcampBookMasterCSVCompleteMail;
use Illuminate\Support\LazyCollection;
use Modules\Bootcamp\Entities\Bootcamp;

class BootcampBookMasterCSVDownload implements ShouldQueue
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
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'bootcampBookmasters-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/botcampBookmasters';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Bootcamp Book Masters',
            'subject1' => 'Bootcamp book masters CSV export started',
            'subject2' => 'Bootcamp book masters CSV export file download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Bootcamp_name',
            'Book name',
        ]);

        $this->getBooks()->each(function ($book) use ($handle) {
            $bookNames = $book->books->pluck('name')->implode(', ');

            if (!empty($bookNames)) {
                fputcsv($handle, [
                    $book->name,
                    $bookNames,
                ]);
            }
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
            new BootcampBookMasterCSVCompleteMail(data: $data)
        );
    }
    /**
     * @return LazyCollection
     */
    private function getBooks()
    {
        $data = collect($this->data);
        return Bootcamp::query()
            ->withSearchAndFilters($this->request, $data)
            // ->with(['weekdayAvailability.weekDay', 'weekdayAvailability.range'])
            ->latest('id')
            ->lazy();
    }
}
