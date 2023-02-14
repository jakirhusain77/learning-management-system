<?php

namespace Modules\Student\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\Enrollment\Emails\EnrollmentNationalBooksDispatchAtNightEmail;
use Modules\Student\Emails\InternationalStudentBooksCsvMail;
use Modules\Student\Entities\Student;

class InternationalStudentsBookCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected array $requestDataArray,
        protected User $user
    ) {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $studentIds = Student::query()
            ->whereNotIn('country', ['india', 'India', 'INDIA'])
            ->withSearchAndFilters(
                $this->requestDataArray,
                collect($this->requestDataArray['data'] ?? [])
            )
            ->latest('id')
            ->get(['id'])
            ->pluck('id');

        $filename =
            'enrollments-book-' . time() . uniqid('bookList', false) . '.csv';

        $fileS3Path = 'exports/tmp/enrollments-book';

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $logs = BookDeliveryLog::query()
            ->whereIn('student_id', $studentIds)
            ->where('is_deliverable', '=', BookDeliveryLog::DELIVERABLE)
            ->lazy(400);

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Order Date',
            'Student ID',
            'Student Name',
            'Email ID',
            'Contact',
            'Course Type',
            'Batch',
            'Course/Bootcamp',
            'SKU',
            'Book Name',
            'Address',
            'City',
            'State',
            'Country',
            'Pin Code',
            'Enrollment Creation Date'
        ]);

        foreach ($logs as $log) {
            fputcsv($handle, [
                today()->format('Y-m-d'),
                $log->student_id,
                $log->student_name,
                $log->student_email,
                $log->phone_number,
                $log->course_type,
                $log->batch,
                $log->course_or_bootcamp_name,
                $log->sku,
                $log->book_name,
                $log->address,
                $log->city,
                $log->state,
                $log->country,
                $log->pin_code,
                $log->enrollment_creation_date
            ]);
        }

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        File::delete($localFileName);

        $emailData = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'International Student',
            'subject2' =>
                'International students books Csv export downloaded file',
            'file_name' => $filename,
            'path' => $storageInstance->url($fileS3Path . '/' . $filename)
        ];

        Mail::to($this->user->email)->send(
            new InternationalStudentBooksCsvMail($emailData)
        );
    }
}
