<?php

namespace Modules\BookDeliveryLog\Jobs;

use App\Models\User;
use Carbon\Carbon;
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
use Modules\BookDeliveryLog\Emails\BookDeliveryLogCSVCompletedMail;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\BookDeliveryLog\Notifications\BookDeliveryLogCsvCompletedNotification;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Notifications\EnrollmentCsvCompletedNotification;

class BookDeliveryLogCsvDownload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'student_book_csv' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/book_delivery_log';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Book Delivery Log',
            'subject1' => 'Book Delivery Log CSV Export Started',
            'subject2' => 'Book Delivery Log CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Order Date',
            'Student ID',
            'Student Name',
            'Contact',
            'Country Code',
            'Email ID',
            'Course Type',
            'Batch',
            'Course/Bootcamp',
            'SKU',
            'Book Name',
            'Address',
            'City',
            'State',
            'Country',
            'Pin Code'
        ]);

        $this->getBokkDeliveryLog()->each(function ($book_delivery_log) use ($handle) {
            fputcsv($handle, [
                date('Y-m-d'),
                $book_delivery_log->student_id,
                $book_delivery_log->student_name,
                $book_delivery_log->student?->countryRelation?->phone_code,
                $book_delivery_log->phone_number,
                $book_delivery_log->student_email,
                $book_delivery_log->course_type,
                $book_delivery_log->batch,
                $book_delivery_log->course_or_bootcamp_name,
                $book_delivery_log->sku,
                $book_delivery_log->book_name,
                $book_delivery_log->address,
                $book_delivery_log->city,
                $book_delivery_log->state,
                $book_delivery_log->country,
                $book_delivery_log->pin_code,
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
            new BookDeliveryLogCsvCompletedNotification($s3FileUrl, $this->user)
        );
        
        Mail::to($this->user->email)->send(
            new BookDeliveryLogCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getBokkDeliveryLog(): LazyCollection
    {
        return BookDeliveryLog::query()
            ->when(
                Arr::has($this->request, 'course_id'),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    $this->request['course_id']
                )
            )
            ->when(
                Arr::has($this->request, 'bootcamp_id'),
                fn(Builder $builder) => $builder->whereIn(
                    'bootcamp_id',
                    $this->request['bootcamp_id']
                )
            )
            ->when(
                Arr::has($this->request, 'created_date_from') && Arr::has($this->request, 'created_date_to'),
                fn(Builder $builder) => $builder->whereBetween(
                    'created_at', [
                        $this->request['created_date_from'],
                        $this->request['created_date_to']
                    ]
                )
            )
            ->when(
                Arr::has($this->request, 'send_date_from') && Arr::has($this->request, 'send_date_to'),
                fn(Builder $builder) => $builder->whereBetween(
                    'sent_on', [
                        $this->request['send_date_from'],
                        $this->request['send_date_to']
                    ]
                )
            )
            ->when(
                Arr::has($this->request, 'is_sent'),
                fn(Builder $builder) => $builder->where(
                    'is_sent',
                    $this->request['is_sent']
                )
            )
            ->when(
                Arr::has($this->request, 'search'),
                fn(Builder $builder) => $builder->where(function($query){
                    $query
                        ->where(
                            'student_code',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'student_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'phone_number',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'student_email',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'course_or_bootcamp_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'sku',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'book_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'address',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'city',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'state',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'city',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'pin_code',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        );
                })
            )
            ->latest('id')
            ->lazy();
    }
}
