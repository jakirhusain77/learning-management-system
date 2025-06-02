<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\BookMaster\Entities\Book;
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
        // $this->updateTheBookDeliveryLogsWithBootcampAdditionalEnrollments();

        $logs = BookDeliveryLog::query()
            ->where('is_sent', '=', BookDeliveryLog::NOT_SENT)
            ->where('is_deliverable', '=', BookDeliveryLog::DELIVERABLE)
            ->where('country', 'LIKE', '%india%')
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
            'sudeep@ipleaders.in',
            'mudit.tandon@omnivio.io',
            'amit.kumar@omnivio.io',
            'operations@omnivio.io',
            'bipul@lawsikho.in',
            'lawsikho14@gmail.com',
            'nancy.mehta@omnivio.io',
            'kishor.jha@omnivio.io',
            'deepak.kumar@omnivio.io'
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
                'created_at'
            ])
            ->where(
                fn (Builder $builder) => $builder
                    ->where('created_at', '>', Carbon::make('2022-11-22'))
                    ->where('status', '=', Enrollment::ACTIVE)
                    ->where('type', '=', Enrollment::NORMAL_ENROLLMENT)
                    ->where(
                        'is_batch_migrated',
                        '=',
                        Enrollment::BATCH_NOT_MIGRATED
                    )
                    ->whereNull('bootcamp_id')
                    ->whereNull('package_id')
                    ->whereDoesntHave('bookDeliveryLog')
                    ->orWhereHas(
                        'bookDeliveryLog',
                        fn (Builder $builder) => $builder
                            ->where('is_sent', '!=', BookDeliveryLog::SENT)
                            ->where(
                                'is_additional',
                                '=',
                                BookDeliveryLog::IS_NOT_ADDITIONAL
                            )
                    )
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
                'bookDeliveryLog.book',
                'bookDeliveryLog.enrollment',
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
            ->whereHas(
                'course',
                fn (Builder $builder) => $builder->whereHas(
                    'courseBooksMapping',
                    fn (Builder $builder) => $builder->where('delivery_start_date', '>', today()),
                    
                    fn (Builder $builder) => $builder->whereHas(
                        'book',
                        fn (Builder $builder) => $builder->where(
                            'is_send_able',
                            '=',
                            Book::SEND_ABLE,
                        )
                    )
                )
            )
            ->groupBy(['student_id', 'course_id'])
            ->lazy(200);

        foreach ($enrollments as $enrollment) {
            $bookDeliveryCountCheck = BookDeliveryLog::query()
                ->where(
                    fn (Builder $builder) => $builder
                        ->where('student_id', '=', $enrollment->student_id)
                        ->where('course_id', '=', $enrollment->course_id)
                        ->where(
                            'is_additional',
                            '=',
                            BookDeliveryLog::IS_NOT_ADDITIONAL
                        )
                        ->whereNull('bootcamp_id')
                )
                ->with(['book'])
                ->get();

            if ($bookDeliveryCountCheck->count() === 0) {
                if ($enrollment?->course?->courseBooksMapping) {
                    foreach ($enrollment?->course?->courseBooksMapping
                        as $mapping) {
                        $deliverAbleStatus = $this->getBookDeliverableStatus(
                            $enrollment,
                            $mapping?->book?->sku
                        );
                        $this->createNormalCourseBookLog(
                            $enrollment,
                            $mapping,
                            $deliverAbleStatus
                        );
                    }
                }
            } else {
                if (
                    $enrollment?->course?->courseBooksMapping &&
                    $enrollment?->course?->courseBooksMapping->count() >
                    $bookDeliveryCountCheck->count()
                ) {
                    // get the book id which is not in the book delivery log from the $enrollment->bootcamp->booksMapping
                    $books = $enrollment?->course?->courseBooksMapping
                        ->whereNotIn(
                            'book_id',
                            $bookDeliveryCountCheck->pluck('book_id')->toArray()
                        )
                        ->all();

                    foreach ($books as $book) {
                        $deliverAbleStatus = $this->getBookDeliverableStatus(
                            $enrollment,
                            $book?->book?->sku
                        );
                        $this->createNormalCourseBookLog(
                            $enrollment,
                            $book,
                            $deliverAbleStatus
                        );
                    }
                }

                $this->updateLogs($bookDeliveryCountCheck, $enrollment);
            }
        }
    }

    /**
     * @param mixed $enrollment
     * @param mixed $sku
     * @return int
     */
    public function getBookDeliverableStatus(mixed $enrollment, mixed $sku): int
    {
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
            !is_null($sku) &&
            today()->lt(Carbon::make($enrollment->created_at)?->addDays(31))
        ) {
            $deliverAbleStatus = BookDeliveryLog::DELIVERABLE;
        }
        return $deliverAbleStatus;
    }

    /**
     * @param mixed $enrollment
     * @param mixed $mapping
     * @param int $deliverAbleStatus
     * @return void
     */
    private function createNormalCourseBookLog(
        mixed $enrollment,
        mixed $mapping,
        int $deliverAbleStatus
    ): void {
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
            'course_or_bootcamp_name' => $enrollment->course->course_name,
            'sku' => $mapping->book->sku,
            'book_name' => $mapping->book->name,
            'address' => $enrollment->student->address,
            'city' => $enrollment->student->city,
            'state' => $enrollment->student->state,
            'country' => $enrollment->student->country,
            'pin_code' => $enrollment->student->pin_code,
            'is_sent' => BookDeliveryLog::NOT_SENT,
            'sent_on' => null,
            'is_deliverable' => $deliverAbleStatus,
            'enrollment_creation_date' => $enrollment->created_at
        ]);
    }

    /**
     * @param Collection|array $bookDeliveryCountCheck
     * @param mixed $enrollment
     * @return void
     */
    private function updateLogs(
        Collection|array $bookDeliveryCountCheck,
        mixed $enrollment
    ): void {
        $logs = $bookDeliveryCountCheck
            ->where('is_sent', '=', BookDeliveryLog::NOT_SENT)
            ->all();

        foreach ($logs as $log) {
            $deliverAbleStatus = $this->getBookDeliverableStatus(
                $enrollment,
                $log?->book?->sku
            );

            BookDeliveryLog::query()
                ->where('id', $log->id)
                ->update([
                    'student_code' => $enrollment->student->reg_code,
                    'student_name' => $enrollment->student->full_name,
                    'phone_number' => $enrollment->student->phone,
                    'student_email' => $enrollment->student->email,
                    'sku' => $log?->book?->sku,
                    'book_name' => $log?->book?->name,
                    'address' => $enrollment->student->address,
                    'city' => $enrollment->student->city,
                    'state' => $enrollment->student->state,
                    'country' => $enrollment->student->country,
                    'pin_code' => $enrollment->student->pin_code,
                    'is_deliverable' => $deliverAbleStatus,
                    'enrollment_creation_date' => $enrollment->created_at
                ]);
        }
    }

    private function updateTheBookDeliveryLogsWithBootcampEnrollments(): void
    {
        $enrollments = Enrollment::query()
            ->select([
                'id',
                'student_id',
                'bootcamp_id',
                'bootcamp_name',
                'created_at'
            ])
            ->where(
                fn (Builder $builder) => $builder
                    ->where('created_at', '>', Carbon::make('2022-04-16'))
                    ->where('status', '=', Enrollment::ACTIVE)
                    ->whereNotNull('bootcamp_id')
                    ->where('type', '=', Enrollment::BOOTCAMP_ENROLLMENT)
                    ->where(
                        'is_batch_migrated',
                        '=',
                        Enrollment::BATCH_NOT_MIGRATED
                    )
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
                }
            ])
            ->groupBy(['student_id', 'bootcamp_id'])
            ->lazy(500);

        foreach ($enrollments as $enrollment) {
            $bookDeliveryCountCheck = BookDeliveryLog::query()
                ->where('student_id', '=', $enrollment->student_id)
                ->where('bootcamp_id', '=', $enrollment->bootcamp_id)
                ->where(
                    'is_additional',
                    '=',
                    BookDeliveryLog::IS_NOT_ADDITIONAL
                )
                ->whereNull('course_id')
                ->with(['book'])
                ->get();

            if ($bookDeliveryCountCheck->count() === 0) {
                if ($enrollment?->bootcamp?->booksMapping) {
                    foreach ($enrollment->bootcamp->booksMapping as $mapping) {
                        $this->createBookLog($enrollment, $mapping);
                    }
                }
            } else {
                if (
                    $enrollment?->bootcamp?->booksMapping &&
                    $enrollment->bootcamp->booksMapping->count() >
                    $bookDeliveryCountCheck->count()
                ) {
                    // get the book id which is not in the book delivery log from the $enrollment->bootcamp->booksMapping
                    $books = $enrollment->bootcamp->booksMapping
                        ->whereNotIn(
                            'book_id',
                            $bookDeliveryCountCheck->pluck('book_id')->toArray()
                        )
                        ->all();

                    foreach ($books as $book) {
                        $this->createBookLog($enrollment, $book);
                    }
                }

                $this->updateLogs($bookDeliveryCountCheck, $enrollment);
            }
        }
    }

    /**
     * @param mixed $enrollment
     * @param mixed $mapping
     * @return void
     */
    private function createBookLog(mixed $enrollment, mixed $mapping): void
    {
        $deliverAbleStatus = $this->getBookDeliverableStatus(
            $enrollment,
            $mapping?->book?->sku
        );
        BookDeliveryLog::query()->create([
            'book_id' => $mapping->book_id,
            'bootcamp_id' => $enrollment->bootcamp_id,
            'student_id' => $enrollment->student_id,
            'student_code' => $enrollment->student->reg_code,
            'student_name' => $enrollment->student->full_name,
            'phone_number' => $enrollment->student->phone,
            'student_email' => $enrollment->student->email,
            'course_type' => BookDeliveryLog::BOOTCAMP_COURSE,
            'course_or_bootcamp_name' => $enrollment->bootcamp?->name,
            'sku' => $mapping->book->sku,
            'book_name' => $mapping->book->name,
            'address' => $enrollment->student->address,
            'city' => $enrollment->student->city,
            'state' => $enrollment->student->state,
            'country' => $enrollment->student->country,
            'pin_code' => $enrollment->student->pin_code,
            'is_sent' => BookDeliveryLog::NOT_SENT,
            'sent_on' => null,
            'is_deliverable' => $deliverAbleStatus,
            'enrollment_creation_date' => $enrollment->created_at
        ]);
    }

    private function updateTheBookDeliveryLogsWithBootcampAdditionalEnrollments(): void
    {
        // get the book delivery logs where the is_additional is true
        $bookDeliveryLogs = BookDeliveryLog::query()
            ->where(function (Builder $query) {
                $query
                    ->where('is_additional', '=', BookDeliveryLog::IS_ADDITIONAL)
                    ->where('is_sent', BookDeliveryLog::NOT_SENT)
                    ->whereRelation('enrollment', 'status', '=', Enrollment::ACTIVE)
                    ->orWhere(function (Builder $subQuery) {
                        $subQuery->whereHas('enrollment', function (Builder $query) {
                            $query->where('status', '=', Enrollment::PENDING);
                            $query->where('is_batch_migrated', '=', Enrollment::BATCH_MIGRATED);
                        });
                    });
            })
            ->with(['book', 'enrollment', 'enrollment.student'])
            ->lazy(300);

        foreach ($bookDeliveryLogs as $log) {
            $deliverAbleStatus = $this->getBookDeliverableStatus(
                $log->enrollment,
                $log?->book?->sku
            );

            BookDeliveryLog::query()
                ->where('id', $log->id)
                ->update([
                    'student_code' => $log->enrollment->student->reg_code,
                    'student_name' => $log->enrollment->student->full_name,
                    'phone_number' => $log->enrollment->student->phone,
                    'student_email' => $log->enrollment->student->email,
                    'sku' => $log?->book?->sku,
                    'book_name' => $log?->book?->name,
                    'address' => $log->enrollment->student->address,
                    'city' => $log->enrollment->student->city,
                    'state' => $log->enrollment->student->state,
                    'country' => $log->enrollment->student->country,
                    'pin_code' => $log->enrollment->student->pin_code,
                    'is_deliverable' => $deliverAbleStatus,
                    'enrollment_creation_date' => $log->enrollment->created_at
                ]);
        }
    }
}
