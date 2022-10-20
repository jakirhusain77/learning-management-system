<?php

namespace App\Console\Commands;

use App\Models\BootcampBook;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Emails\EnrollmentNationalBooksDispatchAtNightEmail;
use Modules\Enrollment\Entities\Enrollment;

class EnrollmentsNationalBooksDispatch extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enrollments:national-books-dispatch';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send a list of enrollments national books dispatch list';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $filename =
            'enrollments-book-' . time() . uniqid('booklist', false) . '.csv';

        $fileS3Path = 'exports/tmp/enrollments-book';

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Order Date',
            'Order No',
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
            'Pin Code'
        ]);

        $enrollments = $this->getEnrollments();
        foreach ($enrollments['rows'] as $value) {
            fputcsv($handle, $value);
        }

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        File::delete($localFileName);

        Mail::to(['dipanjan@lawsikho.in', 'umair@lawsikho.in'])->send(
            new EnrollmentNationalBooksDispatchAtNightEmail(
                $enrollments['addressNotFoundStudents'],
                $fileS3Path
            )
        );
        return 0;
    }

    /**
     * @return array[]
     */
    private function getEnrollments(): array
    {
        $enrollments = Enrollment::query()
            ->whereDate('created_at', today()->subDay())
            ->with(['student', 'course', 'batch'])
            ->latest('id')
            ->lazy();
        $rows = [];
        $addressNotFoundStudents = [];
        foreach ($enrollments as $enrollment) {
            if (
                !is_null($enrollment->student->address) &&
                !is_null($enrollment->student->pin_code) &&
                !is_null($enrollment->student->country)
            ) {
                // Check if the bootcamp_id is not null
                if (is_null($enrollment->bootcamp_id)) {
                    $books = $enrollment->course->books;
                    if ($books->count() > 0) {
                        foreach ($books as $book) {
                            $rows[] = [
                                today()->format('Y-m-d'),
                                '',
                                $enrollment->student->id,
                                $enrollment->student->full_name,
                                $enrollment->student->email,
                                $enrollment->student->phone,
                                'Normal Course',
                                $enrollment->batch?->batch_date,
                                $enrollment->course->course_name,
                                $book->sku,
                                $book->name,
                                $enrollment->student->address,
                                is_null($enrollment->student->city)
                                    ? ''
                                    : $enrollment->student->city,
                                is_null($enrollment->student->state)
                                    ? ''
                                    : $enrollment->student->state,
                                $enrollment->student->country,
                                $enrollment->student->pin_code
                            ];
                        }
                    }
                } else {
                    $books = BootcampBook::query()
                        ->where('bootcamp_id', $enrollment->bootcamp_id)
                        ->get();

                    if ($books->count() > 0) {
                        foreach ($books as $book) {
                            $collection = collect($rows);
                            $collection
                                ->where(
                                    'student_id',
                                    '=',
                                    $enrollment->student->id
                                )
                                ->where(
                                    'bootcamp_id',
                                    '=',
                                    $enrollment->bootcamp_id
                                )
                                ->all();
                            if ($collection->count() < $books->count()) {
                                $rows[] = [
                                    today()->format('Y-m-d'),
                                    '',
                                    $enrollment->student->id,
                                    $enrollment->student->full_name,
                                    $enrollment->student->email,
                                    $enrollment->student->phone,
                                    'Bootcamp',
                                    $enrollment->batch?->batch_date,
                                    $book->bootcamp_name,
                                    $book->sku,
                                    $book->book_name,
                                    $enrollment->student->address,
                                    is_null($enrollment->student->city)
                                        ? ''
                                        : $enrollment->student->city,
                                    is_null($enrollment->student->state)
                                        ? ''
                                        : $enrollment->student->state,
                                    $enrollment->student->country,
                                    $enrollment->student->pin_code
                                ];
                            }
                        }
                    }
                }
            } else {
                $addressNotFoundStudents[] = [
                    'email' => $enrollment->student->email,
                    'full_name' => $enrollment->student->full_name
                ];
            }
        }
        return [
            'rows' => $rows,
            'addressNotFoundStudents' => $addressNotFoundStudents
        ];
    }
}
