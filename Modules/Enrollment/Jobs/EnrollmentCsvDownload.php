<?php

namespace Modules\Enrollment\Jobs;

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
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Notifications\EnrollmentCsvCompletedNotification;


class EnrollmentCsvDownload implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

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
        $filename = 'enrollments-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/enrollments';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Enrollment',
            'subject1' => 'Enrollment CSV Export Started',
            'subject2' => 'Enrollment CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        
        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Enrollment Code',
            'Student Name',
            'Student Email',
            'Country Code',
            'Student Phone',
            'Course Name',
            'Batch',
            'Question Answer',
            'Status',
            'Student’s availability for taking calls',
            'Bootcamp Name',
            'Is Batch Migrated'
        ]);
                

                

        $this->getEnrollments()->chunk(5000)->each(function ($chunk) use ($handle) {
            $chunk->each(function ($enrollment) use ($handle) {
            $questionAnswer = $enrollment->courseOptionalQuestionAnswers->pluck('answer', 'question');

            fputcsv($handle, [
                $enrollment->enrollment_code,
                $enrollment->student->full_name,
                $enrollment->student->email,
                $enrollment->student?->countryRelation?->phone_code,
                $enrollment->student->phone,
                $enrollment->course->course_name,
                $enrollment->batch->batch_date ?? null,
                $questionAnswer,
                $enrollment->status === Enrollment::ACTIVE ? 'ACTIVE' : 'DEACTIVE',
                getStudentWeeklyAvailability($enrollment->student->weekdayAvailability),
                $this->getBootcampName($enrollment),
                $enrollment->is_batch_migrated == Enrollment::BATCH_MIGRATED ? 'Yes' : 'No',
            ]);
            });
        });

      

        try {
            // Ensure that the local file exists
            if (!File::exists($localFileName)) {
                throw new \Exception("File not found: {$localFileName}");
            }

            $storageInstance->putFileAs(
                $fileS3Path,
                new \Illuminate\Http\File($localFileName),
                $filename
            );

        } catch (\Exception $e) {
            \Log::error($e->getMessage());
           
        }

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new EnrollmentCsvCompletedNotification($s3FileUrl, $this->user)
        );

        Mail::to($this->user->email)->send(
            new EnrollmentCSVCompletedMail(data: $data)
        );
    }

 

    /**
     * @return LazyCollection
     */
    private function getEnrollments(): LazyCollection
    {
        return Enrollment::query()
            ->when(
                Arr::has($this->request, 'course_batch_id'),
                fn (Builder $builder) => $builder->whereIn(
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
                fn (Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make($this->request['date_to'])?->addDays()
                )
            )
            ->when(
                Arr::has($this->request, 'course_id'),
                fn (Builder $builder) => $builder->whereIn(
                    'course_id',
                    $this->request['course_id']
                )
            )
            ->when(
                Arr::has($this->request, 'package_id'),
                fn (Builder $builder) => $builder->whereIn(
                    'package_id',
                    $this->request['package_id']
                )
            )
            ->when(
                Arr::has($this->request, 'status'),
                fn (Builder $builder) => $builder->where(
                    'status',
                    $this->request['status']
                )
            )
            ->when(
                Arr::has($this->request, 'bootcamp_name'),
                fn (Builder $builder) => $builder->whereIn(
                    'bootcamp_id',
                    $this->request['bootcamp_name']
                )
            )
              ->when(
                Arr::has($this->request, 'batch_migrate'),
                fn (Builder $builder) => $builder->where(
                    'is_batch_migrated',
                    $this->request['batch_migrate']
                )
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                    Enrollment::NORMAL_ENROLLMENT,
                fn (Builder $builder) => $builder
                    ->whereNull('package_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                    Enrollment::PACKAGE_ENROLLMENT,
                fn (Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                    Enrollment::PACKAGE_BATCH_ENROLLMENT,
                fn (Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNotNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                Arr::has($this->request, 'enrollment_type') &&
                    $this->request['enrollment_type'] ==
                    Enrollment::BOOTCAMP_ENROLLMENT,
                fn (Builder $builder) => $builder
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
                fn (Builder $builder) => $builder->where(function ($query) {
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
            ->with(['student', 'course', 'batch', 'student.weekdayAvailability.range',
            'student.weekdayAvailability.weekDay'])
            ->withSum(
                'studentAssignments as total_exercises',
                'number_of_exercises'
            )
            ->latest('id')
            ->lazy();
    }

    private function getBootcampName($enrollment)
    {
        if (is_null($enrollment->bootcamp_id) && is_null($enrollment->bootcamp_name)) {
            return "";
        }
        return $enrollment->bootcamp_name;
    }
}
