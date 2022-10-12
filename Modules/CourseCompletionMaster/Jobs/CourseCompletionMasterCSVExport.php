<?php

namespace Modules\CourseCompletionMaster\Jobs;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use League\Csv\CannotInsertRecord;
use League\Csv\Writer;
use Modules\CourseCompletionMaster\Emails\CourseCompletionMasterCSVCompletedMail;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;

class CourseCompletionMasterCSVExport implements ShouldQueue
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

    /**
     * Execute the job.
     *
     * @return void
     * @throws FileNotFoundException
     */
    public function handle(): void
    {
        $filename = 'course-completion-master-' . time() . $this->user->id . '.csv';

        $filePath = "exports/tmp/course-completion-master/{$filename}";

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Course Completion Master',
            'subject1' => 'Course Completion Master CSV Export Started',
            'subject2' => 'Course Completion Master CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        $storageInstance->put($filePath, '');

        $fileContent = $storageInstance->get($filePath);

        $course_completion_master = $this->getCourseCompletionMaster();
        try {
            $writer = Writer::createFromString($fileContent);
            $writer->insertOne([
                'Enrollment Code',
                'Student Name',
                'Student Email',
                'Student Phone',
                'Course',
                'Batch',
                'Passing Percentage'
            ]);
            $writer->insertAll($course_completion_master);
        } catch (CannotInsertRecord $e) {
            echo 'exception writer';
        }

        $storageInstance->put($filePath, $writer->getContent());

        $data['path'] = $storageInstance->url($filePath);

        Mail::to($this->user->email)->send(
            new CourseCompletionMasterCSVCompletedMail(data: $data)
        );
    }

    private function getCourseCompletionMaster()
    {
        return Enrollment::query()
            ->where('status', Enrollment::ACTIVE)
            ->whereNotNull('batch_id')
            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('enrollment_code')),
                fn(Builder $builder) => $builder->whereIn(
                    'enrollment_code',
                    request('enrollment_code')
                )
            )
            ->when(
                !is_null(request('course_category')),
                fn(Builder $builder) => $builder->whereHas('course', function (
                    Builder $builder
                ) {
                    $builder->whereIn(
                        'course_category_id',
                        request('course_category')
                    );
                })
            )
            ->when(
                !is_null(request('max_percent')) &&
                    !is_null(request('min_percent')),
                fn(Builder $builder) => $builder->whereBetween(
                    'current_percent',
                    [request('min_percent'), request('max_percent')]
                )
            )
            ->when(
                !is_null(request('start_date')) &&
                    !is_null(request('end_date')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    request('start_date') . ' 00:00:00',
                    request('end_date') . ' 23:59:59'
                ])
            )
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'student_id',
                    request('student_id')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'enrollment_code',
                            'like',
                            request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            request('search') . '%'
                        );
                })
            )
            ->latest()
            ->get()
            ->map(function ($item) {
                return [
                    $item['enrollment_code'],
                    $item['student']['full_name'],
                    $item['student']['email'],
                    $item['student']['phone'],
                    $item['course']['course_name'],
                    $item['batch']['batch_date'],
                    $item['current_percent']
                ];
            });
    }
}
