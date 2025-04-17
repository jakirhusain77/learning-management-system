<?php

namespace Modules\StudentAssignment\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\StudentAssignment\Emails\StudentAssignmentCSVCompletedMail;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Notifications\StudentAssignmentCsvCompletedNotification;

class AssignmentCSVDownload implements ShouldQueue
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
        //
      //  dd($request);
      Log::info('AssignmentCSVDownload job is running.');
    }

    public function handle()
    {
        Log::info('gettting in handle');
        $filename =
            'assignments-' .
            time() .
            uniqid('ass', false) .
            $this->user->id .
            '.csv';
            Log::info($filename);
        $fileS3Path = 'exports/tmp/assignments';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Student Assignment',
            'subject1' => 'Student Assignment CSV Export Started',
            'subject2' => 'Student Assignment CSV Export file Download',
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
            'Topic',
            'Batch',
            'Added Date',
            'Submitted Date',
            'Status',
            'Student’s availability for taking calls'
        ]);
        Log::info('5');
        $this->getAssignments()->chunk(5000, function ($assignments) use ($handle) {
            foreach ($assignments as $assignment) {
                $status = $this->checkTheStatus(
                    $assignment->status,
                    $assignment->submit_counter,
                    $assignment->submission_last_date
                );

                fputcsv($handle, [
                    $assignment->enrollment->enrollment_code,
                    $assignment->enrollment->student->full_name,
                    $assignment->enrollment->student->email,
                    $assignment->enrollment->student?->countryRelation?->phone_code,
                    $assignment->enrollment->student->phone,
                    $assignment->enrollment->course->course_name,
                    $assignment->assignment->topic->title,
                    $assignment->enrollment->batch?->batch_date,
                    $assignment->created_at,
                    $assignment->results->first()->submitted_date ?? '',
                    $status,
                    getStudentWeeklyAvailability($assignment->enrollment->student->weekdayAvailability)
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
        Log::info($s3FileUrl);
        File::delete($localFileName);

        $this->user->notifyNow(
            new StudentAssignmentCsvCompletedNotification(
                $this->user,
                $s3FileUrl
            )
        );

        Mail::to($this->user->email)->send(
            new StudentAssignmentCSVCompletedMail(data: $data)
        );
    }

    private function getAssignments()
    {
        return StudentAssignment::query()
            ->when(
                Arr::has($this->request, 'course_batch_id'),
                fn (Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function (Builder $query) {
                        $query->whereHas('batch', function (Builder $query) {
                            $query->whereIn(
                                'id',
                                $this->request['course_batch_id']
                            );
                        });
                    }
                )
            )
            ->when(
                Arr::has($this->request, 'course_id'),
                fn (Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function (Builder $query) {
                        $query->whereHas('course', function (Builder $query) {
                            $query->whereIn('id', $this->request['course_id']);
                        });
                    }
                )
            )
            ->when(
                Arr::has($this->request, 'topic_id'),
                fn (Builder $builder) => $builder->whereHas(
                    'assignment',
                    function (Builder $query) {
                        $query->whereHas('topic', function (Builder $query) {
                            $query->whereIn('id', $this->request['topic_id']);
                        });
                    }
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
                Arr::has($this->request, 'status') &&
                    $this->request['status'] != 6 &&
                    $this->request['status'] != 2,
                fn (Builder $builder) => $builder->where(
                    'status',
                    $this->request['status']
                )
            )
            ->when(
                Arr::has($this->request, 'status') &&
                    $this->request['status'] == 2,
                fn (Builder $builder) => $builder
                    ->where('status', '!=', 5)
                    ->where('status', '!=', 3)
                    ->where(function ($query) {
                        return $query
                            ->where('submit_counter', '!=', 0)
                            ->where('submission_last_date', '>', date('Y-m-d'));
                    })
            )
            ->when(
                Arr::has($this->request, 'status') &&
                    $this->request['status'] == 6,
                fn (Builder $builder) => $builder
                    ->where('submission_last_date', '<', date('Y-m-d'))
                    ->where('submit_counter', 0)
            )
            ->when(
                Arr::has($this->request, 'search') &&
                    $this->request['search'] !== '',
                fn (Builder $builder) => $builder->where(
                    fn (Builder $query) => $query
                        ->orWhereRelation(
                            'enrollment',
                            'enrollment_code',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'enrollment.student',
                            'full_name',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                )
            )
            ->with([
                'enrollment',
                'assignment',
                'results' => fn ($query) => $query
                    ->select(['id', 'assignment_id', 'submitted_date'])->with(['student.weekdayAvailability.weekDay', 'student.weekdayAvailability.range'])
                    ->latest('id'),
            ])
            ->latest('id');
    }

    private function checkTheStatus(
        $status,
        $submitCounter,
        $submission_last_date
    ): string {
        if (
            $submitCounter === 0 &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'Expired';
        }
        if (
            $status !== StudentAssignment::STATUS_SUBMITTED &&
            $status !== StudentAssignment::STATUS_EVALUATED &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'Expired';
        }

        if ($status === StudentAssignment::STATUS_SUBMITTED) {
            return 'Submitted';
        }

        if ($status === StudentAssignment::STATUS_EVALUATED) {
            return 'Evaluated';
        }

        return 'Pending';
    }
}
