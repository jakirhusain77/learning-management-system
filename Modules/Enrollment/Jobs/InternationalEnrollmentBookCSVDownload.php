<?php

namespace Modules\Enrollment\Jobs;

use App\Models\BootcampBook;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use League\Csv\CannotInsertRecord;
use League\Csv\Writer;
use Modules\Enrollment\Emails\EnrollmentBookCSVCompletedMail;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Notifications\EnrollmentBookCsvExportingCompleted;

class InternationalEnrollmentBookCSVDownload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws FileNotFoundException
     */
    public function handle(): void
    {
        $filename = 'enrollments-book-' . time() . $this->user->id . '.csv';

        // $filePath = "exports/tmp/enrollments-book/{$filename}";

        $fileS3Path = 'exports/tmp/enrollments-book';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Enrollments Book',
            'subject1' => 'Enrollments Book CSV Export Started',
            'subject2' => 'Enrollments Book CSV Export file Download',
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

        foreach ($this->getEnrollments() as $value) {
            fputcsv($handle, $value);
        }

        // $this->getEnrollments()->each(function($enrollment) use ($handle){
        //     fputcsv($handle, [
        //         $data
        //     ]);
        // });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new EnrollmentBookCsvExportingCompleted($this->user, $s3FileUrl)
        );

        // $storageInstance->put($filePath, '');

        // $fileContent = $storageInstance->get($filePath);

        // $enrollments = $this->getEnrollments();
        // try {
        //     $writer = Writer::createFromString($fileContent);
        //     $writer->insertOne([
        //         'Order Date',
        //         'Order No',
        //         'Student ID',
        //         'Student Name',
        //         'Email ID',
        //         'Contact',
        //         'Course Type',
        //         'Batch',
        //         'Course/Bootcamp',
        //         'SKU',
        //         'Book Name',
        //         'Address',
        //         'City',
        //         'State',
        //         'Country',
        //         'Pin Code'
        //     ]);
        //     $writer->insertAll($enrollments);
        // } catch (CannotInsertRecord $e) {
        //     echo 'exception writer';
        // }

        // $storageInstance->put($filePath, $writer->getContent());

        // $data['path'] = $storageInstance->url($filePath);

        Mail::to($this->user->email)->send(
            new EnrollmentBookCSVCompletedMail(data: $data)
        );
    }

    private function getEnrollments()
    {
        $enrollments = Enrollment::query()
            ->when(
                Arr::has($this->request, 'type') && $this->request['type'] == 'international',
                fn(Builder $builder) => $builder->whereRelation(
                    'student',
                    'country',
                    'NOT LIKE',
                    '%' . 'india' . '%'
                )
            )
            ->when(
                Arr::has($this->request, 'course_batch_id'),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    $this->request['course_batch_id']
                )
            )
            ->when(
                Arr::has($this->request, 'date_from') &&
                    $this->request['date_from'] !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make($this->request['date_from']);
                    if (
                        Arr::has($this->request, 'date_to') &&
                        $this->request['date_to'] !== ''
                    ) {
                        $dateTo = Carbon::make($this->request['date_to']);
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                Arr::has($this->request, 'date_to') &&
                    $this->request['date_to'] !== '' &&
                    !Arr::has($this->request, 'date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make($this->request['date_to'])?->addDays()
                )
            )
            ->when(
                Arr::has($this->request, 'course_id'),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    $this->request['course_id']
                )
            )
            ->when(
                Arr::has($this->request, 'package_id'),
                fn(Builder $builder) => $builder->whereIn(
                    'package_id',
                    $this->request['package_id']
                )
            )
            ->when(
                Arr::has($this->request, 'status'),
                fn(Builder $builder) => $builder->where(
                    'status',
                    $this->request['status']
                )
            )
            ->when(
                Arr::has($this->request, 'bootcamp_name'),
                fn(Builder $builder) => $builder->whereIn(
                    'bootcamp_id',
                    $this->request['bootcamp_name']
                )
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                        Enrollment::NORMAL_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNull('package_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                        Enrollment::PACKAGE_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                        Enrollment::PACKAGE_BATCH_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNotNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                        Enrollment::BOOTCAMP_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNull('package_id')
                    ->whereNotNull('bootcamp_id')
                    ->whereNotNull('bootcamp_name')
            )
            ->when(
                Arr::has($this->request, 'is_batch_assigned') &&
                $this->request['is_batch_assigned'] == Enrollment::BATCH_ASSIGNED,
                function (Builder $builder) {
                    return $builder->whereNotNull('batch_id');
                }
            )
            ->when(
                Arr::has($this->request, 'is_batch_assigned') &&
                $this->request['is_batch_assigned'] == Enrollment::BATCH_NOT_ASSIGNED,
                function (Builder $builder) {
                    return $builder->whereNull('batch_id');
                }
            )
            ->when(
                Arr::has($this->request, 'search'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'enrollment_code',
                            'like',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            $this->request['search'] . '%'
                        );
                })
            )
            ->with(['student', 'course', 'batch'])
            ->withSum(
                'studentAssignments as total_exercises',
                'number_of_exercises'
            )
            ->latest('id')
            ->lazy();

        $data = [];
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
                            $data[] = [
                                today()->format('Y-m-d'),
                                '',
                                $enrollment->student->id,
                                $enrollment->student->full_name,
                                $enrollment->student->email,
                                $enrollment->student->phone,
                                'Normal Course',
                                $enrollment->batch?->batch_date,
                                $enrollment->course->course_name,
                                // null,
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
                            $collection = collect($data);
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
                                $data[] = [
                                    today()->format('Y-m-d'),
                                    '',
                                    $enrollment->student->id,
                                    $enrollment->student->full_name,
                                    $enrollment->student->email,
                                    $enrollment->student->phone,
                                    'Bootcamp',
                                    $enrollment->batch?->batch_date,
                                    $book->bootcamp_name,
                                    // $book->bootcamp_id,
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
            }
        }
        return $data;
    }
}
