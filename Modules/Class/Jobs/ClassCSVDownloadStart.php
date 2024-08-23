<?php

namespace Modules\Class\Jobs;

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
use Modules\Class\Emails\ClassCSVCompletedMail;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Notifications\ClassCSVCompletedNotification;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Notifications\EnrollmentCsvCompletedNotification;

class ClassCSVDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request) {}

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'class-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/classes';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Class',
            'subject1' => 'Class CSV Export Started',
            'subject2' => 'Class CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Class Name',
            'Course Batch',
            'Expert',
            'Host',
            'Type',
            'Topic',
            'Start Times',
            'Created At'
        ]);

        $this->getEnrollments()->each(function ($occurrence) use ($handle) {
            $courseBatch = '';
            $experts = [];
            $hosts = [];
            $topics = [];
            $types = [];
            $class_starts = [];
            $course = $occurrence->classes->classCourse->map(
                fn($classCourse) => $classCourse->course->course_name
            )->toArray();
            $batch = $occurrence->classes->classCourse->map(
                fn($classCourse) => $classCourse->classCourseBatch->map(
                    fn($classCourseBatch) => $classCourseBatch->batch->batch_date
                )
            )->toArray();

            foreach ($course as $key => $val) {
                $courseBatch .= $val;
                $courseBatch .= " (";
                foreach ($batch[$key] as $bat) {
                    $courseBatch .= $bat . ", ";
                }
                $courseBatch = substr($courseBatch, 0, -2);
                $courseBatch .= "), ";
            }
            $courseBatch = substr($courseBatch, 0, -2);

            $expert = $occurrence->classes->classExpert->map(
                fn($classExpert) => $classExpert->only('expert_name')
            )->toArray();
            foreach ($expert as $val) {
                $experts[] = $val['expert_name'];
            }
            $experts = implode(',', $experts);

            $host = $occurrence->classes->classHost->map(fn($classHost) => $classHost->only('host_name'))->toArray();
            foreach ($host as $val) {
                $hosts[] = $val['host_name'];
            }
            $hosts = implode(',', $hosts);

            $topicType = $occurrence->classes->classTopicAndType->map(
                fn($classTopicAndType) => $classTopicAndType->only('type', 'topic')
            )->toArray();
            foreach ($topicType as $val) {
                $topics[] = $val['topic'];
                $types[] = $val['type'];
            }
            $topics = implode(',', $topics);
            $types = implode(',', $types);

            $class_start = $occurrence->classes->classOccurranceDate->map(
                fn($classOccurranceDate) => $classOccurranceDate->only('class_start')
            )->toArray();
            foreach ($class_start as $val) {
                $class_starts[] = $val['class_start'];
            }
            $class_starts = implode(',', $class_starts);
            fputcsv($handle, [
                $occurrence->classes->class_name,
                $courseBatch,
                $experts,
                $hosts,
                $types,
                $topics,
                $class_starts,
                $occurrence->classes->created_at,
            ]);
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new ClassCSVCompletedNotification($s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new ClassCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getEnrollments(): LazyCollection
    {
        return ClassOccurranceDate::query()
            ->when(
                Arr::has($this->request, 'search'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'classes',
                            'class_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classExpert',
                                'expert_name',
                                'LIKE',
                                '%' . $this->request['search'] . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classHost',
                                'host_name',
                                'LIKE',
                                '%' . $this->request['search'] . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classTopicAndType',
                                'topic',
                                'LIKE',
                                '%' . $this->request['search'] . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereHas(
                                'classCourse',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . $this->request['search'] . '%'
                                )
                            )
                        );
                })
            )
            ->when(
                Arr::has($this->request, 'min_date') && Arr::has($this->request, 'max_date'),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->whereBetween(
                        'created_at',
                        [
                            date('Y-m-d', strtotime($this->request['min_date'])) . ' 00:00:00',
                            date('Y-m-d', strtotime($this->request['max_date'])) . ' 23:59:59'
                        ]
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'status'),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        $this->request['status']
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'course_id'),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classCourse',
                        fn(Builder $builder) => $builder->whereRelation(
                            'course',
                            'id',
                            $this->request['course_id']
                        )
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'package_id'),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classPackage',
                        fn(Builder $builder) => $builder->whereRelation(
                            'package',
                            'id',
                            $this->request['package_id']
                        )
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'batch_id'),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $query) => $query->whereHas(
                        'classCourse',
                        function (Builder $query) {
                            $query->whereHas('classCourseBatch', function (
                                Builder $query
                            ) {
                                $query->whereHas(
                                    'batch',
                                    fn(Builder $query) => $query->where(
                                        'id',
                                        $this->request['batch_id']
                                    )
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'class_time') && $this->request['class_time'] == 'F',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '>=',
                    date('Y-m-d H:i:s')
                )
            )
            ->when(
                Arr::has($this->request, 'class_time') && $this->request['class_time'] == 'P',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '<=',
                    date('Y-m-d H:i:s')
                )
            )
            ->orderBy('class_start', 'DESC')
            ->latest('id')
            ->lazy();
    }
}
