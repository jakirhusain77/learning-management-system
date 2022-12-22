<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\Enrollment\Emails\EnrollmentNationalBooksDispatchAtNightEmail;
use Modules\Enrollment\Entities\Enrollment;

class EnrollmentsBooksDispatch extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enrollments:books-dispatch';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send a list of enrollments books dispatch list';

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
    public function handle(): int
    {
        $filename =
            'enrollments-book-' . time() . uniqid('bookList', false) . '.csv';

        $fileS3Path = 'exports/tmp/enrollments-book';

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $this->updateTheBookDeliveryLogsWithStandAloneEnrollments();
        $this->updateTheBookDeliveryLogsWithBootcampEnrollments();

        $logs = BookDeliveryLog::query()
            ->where('is_sent', '=', BookDeliveryLog::NOT_SENT)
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
            'Pin Code'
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
                $log->pin_code
            ]);
            $log->update([
                'is_sent' => BookDeliveryLog::SENT,
                'sent_on' => today()->format('Y-m-d'),
                'is_deliverable' => BookDeliveryLog::DELIVERABLE
            ]);
        }

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        File::delete($localFileName);

        Mail::to([
            'dipanjan@lawsikho.in',
            'umair@lawsikho.in'
            //            'sudeep@ipleaders.in',
            //            'mudit.tandon@omnivio.io',
            //            'amit.kumar@omnivio.io',
            //            'operations@omnivio.io',
            //            'bipul@lawsikho.in',
            //            'support@lawsikho.in',
            //            'lawsikho14@gmail.com'
        ])->send(
            new EnrollmentNationalBooksDispatchAtNightEmail(
                $fileS3Path . '/' . $filename
            )
        );
        return 0;
    }

    private function updateTheBookDeliveryLogsWithStandAloneEnrollments(): void
    {
        $enrollments = Enrollment::query()
            ->select([
                'id',
                'student_id',
                'course_id',
                'batch_id',
                'bootcamp_id',
                'bootcamp_name'
            ])
            ->where(
                fn(Builder $builder) => $builder
                    ->where('created_at', '>', Carbon::make('2022-11-22'))
                    ->where('status', '=', Enrollment::ACTIVE)
                    ->whereNull('bootcamp_id')
                    ->whereNull('package_id')
            )
            ->whereDoesntHave('bookDeliveryLog')
            ->orWhereRelation(
                'bookDeliveryLog',
                'is_sent',
                '!=',
                BookDeliveryLog::SENT
            )
            ->with([
                'student' => function ($query) {
                    $query->select([
                        'id',
                        'full_name',
                        'reg_code',
                        'email',
                        'phone',
                        'address',
                        'city',
                        'state',
                        'country',
                        'pin_code'
                    ]);
                },
                'bookDeliveryLog',
                'course' => function ($query) {
                    $query->select(['id', 'course_name']);
                },
                'course.courseBooksMapping' => function ($query) {
                    $query->select([
                        'id',
                        'book_id',
                        'course_id',
                        'delivery_start_date'
                    ]);
                },
                'course.courseBooksMapping.book' => function ($query) {
                    $query->select(['id', 'name', 'sku', 'is_send_able']);
                },
                'batch' => function ($query) {
                    $query->select(['id', 'batch_date']);
                }
            ])
            ->groupBy(['student_id', 'course_id'])
            ->lazy(200);

        foreach ($enrollments as $enrollment) {
            foreach ($enrollment->course->courseBooksMapping as $mapping) {
                $deliverAbleStatus = $this->getBookDeliverableStatus(
                    $enrollment,
                    $mapping
                );

                if ($enrollment->bookDeliveryLog->count() < 1) {
                    BookDeliveryLog::query()->create([
                        'enrollment_id' => $enrollment->id,
                        'book_id' => $mapping->book_id,
                        'bootcamp_id' => $enrollment->bootcamp_id,
                        'student_id' => $enrollment->student_id,
                        'course_id' => $enrollment->course_id,
                        'student_code' => $enrollment->student->reg_code,
                        'student_name' => $enrollment->student->full_name,
                        'phone_number' => $enrollment->student->phone,
                        'student_email' => $enrollment->student->email,
                        'course_type' => BookDeliveryLog::NORMAL_COURSE,
                        'batch' => $enrollment->batch?->batch_date,
                        'course_or_bootcamp_name' =>
                            $enrollment->course->course_name,
                        'sku' => $mapping->book->sku,
                        'book_name' => $mapping->book->name,
                        'address' => $enrollment->student->address,
                        'city' => $enrollment->student->city,
                        'state' => $enrollment->student->state,
                        'country' => $enrollment->student->country,
                        'pin_code' => $enrollment->student->pin_code,
                        'is_sent' => BookDeliveryLog::NOT_SENT,
                        'sent_on' => null,
                        'is_deliverable' => $deliverAbleStatus
                    ]);
                } else {
                    foreach ($enrollment->bookDeliveryLog as $log) {
                        $log->update([
                            'book_id' => $mapping->book_id,
                            'bootcamp_id' => $enrollment->bootcamp_id,
                            'student_id' => $enrollment->student_id,
                            'course_id' => $enrollment->course_id,
                            'student_code' => $enrollment->student->reg_code,
                            'student_name' => $enrollment->student->full_name,
                            'phone_number' => $enrollment->student->phone,
                            'student_email' => $enrollment->student->email,
                            'course_type' => BookDeliveryLog::NORMAL_COURSE,
                            'batch' => $enrollment->batch?->batch_date,
                            'course_or_bootcamp_name' =>
                                $enrollment->course->course_name,
                            'sku' => $mapping->book->sku,
                            'book_name' => $mapping->book->name,
                            'address' => $enrollment->student->address,
                            'city' => $enrollment->student->city,
                            'state' => $enrollment->student->state,
                            'country' => $enrollment->student->country,
                            'pin_code' => $enrollment->student->pin_code,
                            'is_deliverable' => $deliverAbleStatus
                        ]);
                    }
                }
            }
        }
    }

    /**
     * @param mixed $enrollment
     * @param mixed $book
     * @return int
     */
    private function getBookDeliverableStatus(
        mixed $enrollment,
        mixed $book
    ): int {
        $deliverAbleStatus = BookDeliveryLog::NOT_DELIVERABLE;

        if (
            !is_null($enrollment->student->address) &&
            !is_null($enrollment->student->city) &&
            !is_null($enrollment->student->pin_code) &&
            !is_null($enrollment->student->state) &&
            !empty($enrollment->student->address) &&
            !empty($enrollment->student->city) &&
            !empty($enrollment->student->pin_code) &&
            !empty($enrollment->student->state) &&
            !is_null($book->book->sku)
        ) {
            $deliverAbleStatus = BookDeliveryLog::DELIVERABLE;
        }
        return $deliverAbleStatus;
    }

    private function updateTheBookDeliveryLogsWithBootcampEnrollments(): void
    {
        $enrollments = Enrollment::query()
            ->select([
                'id',
                'student_id',
                'course_id',
                'batch_id',
                'bootcamp_id',
                'bootcamp_name'
            ])
            ->where(
                fn(Builder $builder) => $builder
                    ->where('created_at', '>', Carbon::make('2022-04-16'))
                    ->where('status', '=', Enrollment::ACTIVE)
                    ->whereNotNull('bootcamp_id')
            )
            ->withCount(['bookDeliveryLog', 'books'])
            ->with([
                'student' => function ($query) {
                    $query->select([
                        'id',
                        'full_name',
                        'reg_code',
                        'email',
                        'phone',
                        'address',
                        'city',
                        'state',
                        'country',
                        'pin_code'
                    ]);
                },
                'bookDeliveryLog',
                'course' => function ($query) {
                    $query->select(['id', 'course_name']);
                },
                'bootcamp' => function ($query) {
                    $query->select(['id', 'name']);
                },
                'bootcamp.booksMapping' => function ($query) {
                    $query->select([
                        'id',
                        'book_id',
                        'bootcamp_id',
                        'delivery_start_date'
                    ]);
                },
                'bootcamp.booksMapping.book' => function ($query) {
                    $query->select(['id', 'name', 'sku', 'is_send_able']);
                },
                'batch' => function ($query) {
                    $query->select(['id', 'batch_date']);
                }
            ])
            ->groupBy(['student_id', 'bootcamp_id'])
            ->lazy(200);

        foreach ($enrollments as $enrollment) {
            if (
                !is_null($enrollment?->bootcamp?->booksMapping) &&
                $enrollment->books_count > $enrollment->book_delivery_log_count
            ) {
                if ($enrollment->bookDeliveryLog->count() < 1) {
                    foreach ($enrollment->bootcamp->booksMapping as $mapping) {
                        $deliverAbleStatus = $this->getBookDeliverableStatus(
                            $enrollment,
                            $mapping
                        );
                        BookDeliveryLog::query()->create([
                            'enrollment_id' => $enrollment->id,
                            'book_id' => $mapping->book_id,
                            'bootcamp_id' => $enrollment->bootcamp_id,
                            'student_id' => $enrollment->student_id,
                            'student_code' => $enrollment->student->reg_code,
                            'student_name' => $enrollment->student->full_name,
                            'phone_number' => $enrollment->student->phone,
                            'student_email' => $enrollment->student->email,
                            'course_type' => BookDeliveryLog::BOOTCAMP_COURSE,
                            'batch' => $enrollment->batch?->batch_date,
                            'course_or_bootcamp_name' =>
                                $enrollment->bootcamp?->name,
                            'sku' => $mapping->book->sku,
                            'book_name' => $mapping->book->name,
                            'address' => $enrollment->student->address,
                            'city' => $enrollment->student->city,
                            'state' => $enrollment->student->state,
                            'country' => $enrollment->student->country,
                            'pin_code' => $enrollment->student->pin_code,
                            'is_sent' => BookDeliveryLog::NOT_SENT,
                            'sent_on' => null,
                            'is_deliverable' => $deliverAbleStatus
                        ]);
                    }
                } else {
                    if (
                        $enrollment->bootcamp->booksMapping->count() >
                        $enrollment->bookDeliveryLog->count()
                    ) {
                        // get the book id which is not in the book delivery log from the $enrollment->bootcamp->booksMapping
                        $books = $enrollment->bootcamp->booksMapping
                            ->whereNotIn(
                                'book_id',
                                $enrollment->bookDeliveryLog->pluck('book_id')
                            )
                            ->all();

                        foreach ($books as $book) {
                            $deliverAbleStatus = $this->getBookDeliverableStatus(
                                $enrollment,
                                $book
                            );

                            BookDeliveryLog::query()->create([
                                'enrollment_id' => $enrollment->id,
                                'book_id' => $book->book_id,
                                'bootcamp_id' => $enrollment->bootcamp_id,
                                'student_id' => $enrollment->student_id,
                                'student_code' =>
                                    $enrollment->student->reg_code,
                                'student_name' =>
                                    $enrollment->student->full_name,
                                'phone_number' => $enrollment->student->phone,
                                'student_email' => $enrollment->student->email,
                                'course_type' =>
                                    BookDeliveryLog::BOOTCAMP_COURSE,
                                'course_or_bootcamp_name' =>
                                    $enrollment->bootcamp?->name,
                                'sku' => $book->book->sku,
                                'book_name' => $book->book->name,
                                'address' => $enrollment->student->address,
                                'city' => $enrollment->student->city,
                                'state' => $enrollment->student->state,
                                'country' => $enrollment->student->country,
                                'pin_code' => $enrollment->student->pin_code,
                                'is_sent' => BookDeliveryLog::NOT_SENT,
                                'sent_on' => null,
                                'is_deliverable' => $deliverAbleStatus
                            ]);
                        }
                    }
                    foreach ($enrollment->bookDeliveryLog as $log) {
                        // get the book from $books where the id is equal to the book_id of the $log
                        $book = $enrollment->bootcamp->booksMapping
                            ->where('book_id', $log->book_id)
                            ->first();

                        $deliverAbleStatus = $this->getBookDeliverableStatus(
                            $enrollment,
                            $book
                        );

                        $log->update([
                            'student_code' => $enrollment->student->reg_code,
                            'student_name' => $enrollment->student->full_name,
                            'phone_number' => $enrollment->student->phone,
                            'student_email' => $enrollment->student->email,
                            'sku' => $book->book->sku,
                            'book_name' => $book->book->name,
                            'address' => $enrollment->student->address,
                            'city' => $enrollment->student->city,
                            'state' => $enrollment->student->state,
                            'country' => $enrollment->student->country,
                            'pin_code' => $enrollment->student->pin_code,
                            'is_deliverable' => $deliverAbleStatus
                        ]);
                    }
                }
            }
        }
    }
}
