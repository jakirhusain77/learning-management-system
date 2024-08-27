<?php

namespace Modules\BookMaster\Jobs;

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
use Modules\BookMaster\Emails\BookMasterCSVCompleteMail;
use Illuminate\Support\LazyCollection;
use Modules\BookMaster\Entities\Book;
use Modules\Course\Entities\Course;

class BookMasterCSVDownloadStart implements ShouldQueue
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
        $filename = 'book-masters-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/book-masters';
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'BookMaster',
            'subject1' => 'BookMaster CSV Export Started',
            'subject2' => 'Book Master CSV Export file Download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }
        $localFileName = storage_path("tmp/{$filename}");
        $handle = fopen($localFileName, 'w');
        fputcsv($handle, [
            'Courses',
            'Book Name',
            'SKU',
        ]);
        $this->getCourses()->each(function ($book) use ($handle) {
            fputcsv($handle, [
                $book->courses->pluck('course_name')->implode(', '),
                $book->name,
                $book->sku,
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
            new BookMasterCSVCompleteMail(data: $data)
        );
    }
    /**
     * @return LazyCollection
     */
    private function getCourses()
    {
        $data = collect($this->data);
        return Book::query()
            ->withSearchAndFilters($this->request, $data)
            // ->with(['weekdayAvailability.weekDay', 'weekdayAvailability.range'])
            ->latest('id')
            ->lazy();
    }
}
