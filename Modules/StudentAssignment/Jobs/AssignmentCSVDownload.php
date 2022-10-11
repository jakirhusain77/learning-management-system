<?php

namespace Modules\StudentAssignment\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use League\Csv\CannotInsertRecord;
use League\Csv\Writer;
use Modules\StudentAssignment\Emails\StudentAssignmentCSVCompletedMail;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Notifications\AssignmentCSVExportCompleted;

class AssignmentCSVDownload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user)
    {
        //
    }

    public function handle()
    {
        $filename =
            'assignments-' .
            time() .
            uniqid('ass', false) .
            $this->user->id .
            '.csv';

        $filePath = "exports/tmp/assignments/{$filename}";

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Student Assignment',
            'subject1' => 'Student Assignment CSV Export Started',
            'subject2' => 'Student Assignment CSV Export file Download',
            'file_name' => $filename
        ];
        $storageInstance = Storage::disk('s3');

        $storageInstance->put($filePath, '');

        $fileContent = $storageInstance->get($filePath);

        $writer = $this->putAssignmentsToCSV($fileContent);

        $storageInstance->put($filePath, $writer->getContent());

        $data['path'] = $storageInstance->url($filePath);

        Mail::to($this->user->email)->send(
            new StudentAssignmentCSVCompletedMail(data: $data)
        );
    }

    private function putAssignmentsToCSV($fileContent)
    {
        $writer = Writer::createFromString($fileContent);
        $writer->insertOne([
            'Enrollment Code',
            'Student Name',
            'Course Name',
            'Topic',
            'Batch',
            'Added Date',
            'Submitted Date',
            'Status'
        ]);
        StudentAssignment::query()
            ->when(
                !is_null(request('course_batch_id')) &&
                    $this->checkCourseBatchIds(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function (Builder $query) {
                        $query->whereHas('batch', function (Builder $query) {
                            $query->whereIn('id', request('course_batch_id'));
                        });
                    }
                )
            )
            ->when(
                !is_null(request('course_id')) &&
                    $this->checkCourseIds(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollment',
                    function (Builder $query) {
                        $query->whereHas('course', function (Builder $query) {
                            $query->whereIn('id', request('course_id'));
                        });
                    }
                )
            )
            ->when(
                !is_null(request('topic_id')) &&
                    $this->checkTopicIds(request('topic_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'assignment',
                    function (Builder $query) {
                        $query->whereHas('topic', function (Builder $query) {
                            $query->whereIn('id', request('topic_id'));
                        });
                    }
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))->addDays()
                )
            )
            ->when(
                !is_null(request('status')) && request('status') != 6,
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('status')) && request('status') == 6,
                fn(Builder $builder) => $builder
                    ->where('submission_last_date', '<', date('Y-m-d'))
                    ->where('submit_counter', 0)
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->whereRelation(
                        'enrollment',
                        'enrollment_code',
                        'LIKE',
                        request('search') . '%'
                    )
                    ->orWhereHas('enrollment', function ($query) {
                        $query->whereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            request('search') . '%'
                        );
                    })
                    ->orWhereHas('enrollment', function ($query) {
                        $query->whereRelation(
                            'course',
                            'course_name',
                            'LIKE',
                            request('search') . '%'
                        );
                    })
                    ->orWhereHas('assignment', function ($query) {
                        $query->whereRelation(
                            'topic',
                            'title',
                            'LIKE',
                            request('search') . '%'
                        );
                    })
            )
            ->with([
                'enrollment',
                'assignment',
                'results' => fn($query) => $query
                    ->select(['id', 'assignment_id', 'submitted_date'])
                    ->latest()
                    ->take(1)
            ])
            ->latest()
            ->lazy()
            ->each(function ($row) use ($writer) {
                try {
                    $status = $this->checkTheStatus(
                        $row->status,
                        $row->submit_counter,
                        $row->submission_last_date
                    );
                    $writer->insertOne([
                        $row->enrollment->enrollment_code,
                        $row->enrollment->student->full_name,
                        $row->enrollment->course->course_name,
                        $row->assignment->topic->title,
                        $row->enrollment->batch?->batch_date,
                        $row->created_at,
                        $row->results->first()->submitted_date ?? '',
                        $status
                    ]);
                } catch (CannotInsertRecord $e) {
                    echo 'exception writer';
                }
            });

        return $writer;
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
