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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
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
        $filename =
            'course-completion-master-' . time() . $this->user->id . '.csv';

        // $filePath = "exports/tmp/course-completion-master/{$filename}";
        $fileS3Path = 'exports/tmp/course-completion-master';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Course Completion Master',
            'subject1' => 'Course Completion Master CSV Export Started',
            'subject2' => 'Course Completion Master CSV Export file Download',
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
            'Student Phone',
            'Course',
            'Batch',
            'Passing Percentage',
            'Status',
            'More Info',
            'Enrollment Added At',
            'Enrollment Code Created',
            'Enrollment Expire At'
        ]);

        $this->getCourseCompletionMaster()->each(function ($ccm) use ($handle) {
            fputcsv($handle, [
                $ccm->enrollment_code,
                $ccm->student->full_name,
                $ccm->student->email,
                $ccm->student->phone,
                $ccm->course->course_name,
                $ccm->batch->batch_date,
                $ccm->current_percent,
                null,
                null,
                $ccm->created_at,
                $ccm->enrollment_code_created_at,
                $ccm->course_expiry_date
            ]);
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $data['path'] = $storageInstance->url($fileS3Path . '/' . $filename);

        File::delete($localFileName);

        // $storageInstance->put($filePath, '');

        // $fileContent = $storageInstance->get($filePath);

        // $course_completion_master = $this->getCourseCompletionMaster();
        // try {
        //     $writer = Writer::createFromString($fileContent);
        //     $writer->insertOne([
        //         'Enrollment Code',
        //         'Student Name',
        //         'Student Email',
        //         'Student Phone',
        //         'Course',
        //         'Batch',
        //         'Passing Percentage'
        //     ]);
        //     $writer->insertAll($course_completion_master);
        // } catch (CannotInsertRecord $e) {
        //     echo 'exception writer';
        // }

        // $storageInstance->put($filePath, $writer->getContent());

        // $data['path'] = $storageInstance->url($filePath);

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
                Arr::has($this->request, 'course_batch_id'),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    $this->request['course_batch_id']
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
                Arr::has($this->request, 'enrollment_code'),
                fn(Builder $builder) => $builder->whereIn(
                    'enrollment_code',
                    $this->request['enrollment_code']
                )
            )
            ->when(
                Arr::has($this->request, 'course_category'),
                fn(Builder $builder) => $builder->whereHas('course', function (
                    Builder $builder
                ) {
                    $builder->whereIn(
                        'course_category_id',
                        $this->request['course_category']
                    );
                })
            )
            ->when(
                Arr::has($this->request, 'max_percent') &&
                    Arr::has($this->request, 'min_percent'),
                fn(Builder $builder) => $builder->whereBetween(
                    'current_percent',
                    [
                        $this->request['min_percent'],
                        $this->request['max_percent']
                    ]
                )
            )
            ->when(
                Arr::has($this->request, 'start_date') &&
                    Arr::has($this->request, 'end_date'),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    $this->request['start_date'] . ' 00:00:00',
                    $this->request['end_date'] . ' 23:59:59'
                ])
            )
            ->when(
                !is_null(request('course_expiry_start_date')) &&
                !is_null(request('course_expiry_end_date')),
                fn(Builder $builder) => $builder->whereBetween(
                    'course_expiry_date',
                    [request('course_expiry_start_date') . " 00:00:00", request('course_expiry_end_date') . ' 23:59:59']
                )
            )
            ->when(
                Arr::has($this->request, 'student_id'),
                fn(Builder $builder) => $builder->whereIn(
                    'student_id',
                    $this->request['student_id']
                )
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
            ->latest()
            ->lazy();
    }
}
