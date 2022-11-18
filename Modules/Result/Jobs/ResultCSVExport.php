<?php

namespace Modules\Result\Jobs;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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
use League\Csv\CannotInsertRecord;
use League\Csv\Writer;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Result\Notifications\ResultsCsvCompletedNotification;

class ResultCSVExport implements ShouldQueue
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
        $filename = 'results-' . time() . $this->user->id . '.csv';

        // $filePath = "exports/tmp/results/{$filename}";
        $fileS3Path = 'exports/tmp/results';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Result',
            'subject1' => 'Result CSV Export Started',
            'subject2' => 'Result CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        // DYNAMIC HEADER
        $headers = [
            'Enrollment Code',
            'Student Name',
            'Course Name',
            'Batch',
            'Assignment No',
            'Exercise Type',
            'Topic',
            'Plagiarism',
            'Submitted Date',
            'Evaluator',
            'Evaluation Date',
            'Mark Deduction'
        ];

        // CHECK MAX SCORES NUMBER FOR RESULT TABLE
        $exercise_count = [];
        foreach ($this->getResults() as $result) {
            $exercise = $result->resultExerciseScores;
            $exercise_count[] = count($exercise);
        }
        $max_count = max($exercise_count);
        if ($max_count > 0) {
            $scores = [];
            for ($i = 1; $i <= $max_count; $i++) {
                $headers[] = 'Score - ' . $i;
            }
        }

        fputcsv($handle, $headers);

        $this->getResults()->each(function ($result) use ($handle) {
            $output = [
                $result->student_assignment->enrollment->enrollment_code,
                $result->student->full_name,
                $result->student_assignment->enrollment->course->course_name,
                $result->student_assignment->enrollment->batch->batch_date ??
                null,
                $result->student_assignment->assignment->assignment_code,
                $result->student_assignment->assignment->assignment_type === 0
                    ? 'Subjective'
                    : 'Written',
                $result->student_assignment->assignment->topic->title ?? null,
                $result->plagiarism_result,
                $result->submitted_date,
                $result->evaluator->first_name ??
                null . ' ' . $result->evaluator->last_name,
                $result->evaluation_date,
                $result->waive_marks
            ];

            // GET RESULT EXERCISES SCORE & PUT IT IN CSV'S COLUMN
            foreach ($result->resultExerciseScores as $score) {
                $output[] = $score->obtain_marks;
            }

            fputcsv($handle, $output);
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(new ResultsCsvCompletedNotification($s3FileUrl, $this->user));

        Mail::to($this->user->email)->send(
            new EnrollmentCSVCompletedMail(data: $data)
        );

        // $storageInstance->put($filePath, '');

        // $fileContent = $storageInstance->get($filePath);

        // $results = $this->getResults();
        // try {
        //     $writer = Writer::createFromString($fileContent);
        //     $writer->insertOne([
        //         'Enrollment Code',
        //         'Student Name',
        //         'Course Name',
        //         'Batch',
        //         'Assignment No',
        //         'Exercise Type',
        //         'Topic',
        //         'Plagiarism',
        //         'Submitted Date',
        //         'Evaluator',
        //         'Evaluation Date'
        //     ]);
        //     $writer->insertAll($results);
        // } catch (CannotInsertRecord $e) {
        //     echo 'exception writer';
        // }

        // $storageInstance->put($filePath, $writer->getContent());

        // $data['path'] = $storageInstance->url($filePath);

        // Mail::to($this->user->email)->send(
        //     new EnrollmentCSVCompletedMail(data: $data)
        // );
    }

    /**
     * @return LazyCollection
     */
    private function getResults(): LazyCollection
    {
        return Result::query()
            ->where('latest', Result::ACTIVE)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->where('status', '!=', Result::RESUBMIT);
                    $query->where('status', '!=', Result::DEACTIVE);
                });
                $query->orWhere(function ($query) {
                    $query->where('status', '!=', Result::DEACTIVE);
                    $query->where('plagiarism_result', '>=', 40);
                });
            })

            // ->where(function ($query) {
            //         $query->where('status', '!=', Result::RESUBMIT)
            //             ->where('status', '!=', Result::DEACTIVE);
            // })
            // ->orWhere(function ($query) {
            //     $query->where('status', '!=', Result::DEACTIVE)
            //         ->where('plagiarism_result', '>=', 40);
            // })
            ->when(
                Arr::has($this->request, 'evaluator'),
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    $this->request['evaluator']
                )
            )
            ->when(
                Arr::has($this->request, 'evaluation_status') &&
                    $this->checkEvaluationStatus(
                        $this->request['evaluation_status']
                    ),
                function (Builder $builder) {
                    if (
                        $this->request['evaluation_status'] ===
                        'Evaluation OverDue'
                    ) {
                        $builder
                            ->where('status', '=', Result::ACTIVE)
                            ->whereDate(
                                'evaluation_due_date',
                                '<',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        $this->request['evaluation_status'] === 'Evaluation Due'
                    ) {
                        $builder
                            ->where('status', '=', Result::ACTIVE)
                            ->where(
                                'evaluation_due_date',
                                '>',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        $this->request['evaluation_status'] ===
                        'Evaluation Completed'
                    ) {
                        $builder->where('status', '=', Result::EVALUATED);
                    }
                }
            )
            ->when(
                Arr::has($this->request, 'student'),
                fn(Builder $builder) => $builder->where(
                    'student_id',
                    '=',
                    $this->request['student']
                )
            )
            ->when(
                Arr::has($this->request, 'course_id'),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function ($query) {
                            $query->whereHas('enrollment', function ($query) {
                                $query->whereRelation(
                                    'course',
                                    'id',
                                    '=',
                                    $this->request['course_id']
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'assignment_type') &&
                    $this->checkAssignmentType(
                        $this->request['assignment_type']
                    ),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function (Builder $query) {
                            $query->whereRelation(
                                'assignment',
                                'assignment_type',
                                '=',
                                $this->request['assignment_type']
                            );
                        }
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'batch_ids') &&
                    $this->checkBatchIds($this->request['batch_ids']),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function (Builder $query) {
                            $query->whereHas('enrollment', function (
                                Builder $query
                            ) {
                                $query->whereHas(
                                    'batch',
                                    fn(Builder $query) => $query->whereIn(
                                        'id',
                                        $this->request['batch_ids']
                                    )
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                Arr::has($this->request, 'student') &&
                    $this->request['student'] !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'student',
                    'id',
                    '=',
                    $this->request['student']
                )
            )
            ->when(Arr::has($this->request, 'submitted_date_from'), function (
                Builder $builder
            ) {
                $submittedDateFrom = Carbon::make(
                    $this->request['submitted_date_from']
                )?->format('Y-m-d');
                if (Arr::has($this->request, 'submitted_date_to')) {
                    $submittedDateTo = Carbon::make(
                        $this->request['submitted_date_to']
                    )
                        ?->addDay()
                        ->format('Y-m-d');
                    return $builder->whereBetween('submitted_date', [
                        $submittedDateFrom,
                        $submittedDateTo
                    ]);
                }

                return $builder->where(
                    'submitted_date',
                    '>',
                    $submittedDateFrom
                );
            })
            ->when(
                Arr::has($this->request, 'submitted_date_to') &&
                    !Arr::has($this->request, 'submitted_date_from'),
                fn(Builder $builder) => $builder->where(
                    'submitted_date',
                    '<',
                    Carbon::make($this->request['submitted_date_to'])
                        ?->addDay()
                        ->format('Y-m-d')
                )
            )
            ->when(Arr::has($this->request, 'evaluation_date_from'), function (
                Builder $builder
            ) {
                $submittedDateFrom = Carbon::make(
                    $this->request['evaluation_date_from']
                )?->format('Y-m-d');
                if (Arr::has($this->request, 'evaluation_date_to')) {
                    $submittedDateTo = Carbon::make(
                        $this->request['evaluation_date_to']
                    )
                        ?->addDay()
                        ->format('Y-m-d');
                    return $builder->whereBetween('evaluation_date', [
                        $submittedDateFrom,
                        $submittedDateTo
                    ]);
                }

                return $builder->where(
                    'evaluation_date',
                    '>',
                    $submittedDateFrom
                );
            })
            ->when(
                Arr::has($this->request, 'evaluation_date_to') &&
                    !Arr::has($this->request, 'evaluation_date_from'),
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<',
                    Carbon::make($this->request['evaluation_date_to'])
                        ?->addDays()
                        ->format('Y-m-d')
                )
            )
            ->when(
                Arr::has($this->request, 'search') &&
                    $this->request['search'] !== '',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->whereRelation(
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
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereHas(
                                'assignment',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'topic',
                                    'title',
                                    'LIKE',
                                    $this->request['search'] . '%'
                                )
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'assignment',
                                'topic_id',
                                'LIKE',
                                $this->request['search'] . '%'
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'assignment',
                                'assignment_code',
                                'LIKE',
                                $this->request['search'] . '%'
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'enrollment',
                                'enrollment_code',
                                'LIKE',
                                $this->request['search'] . '%'
                            )
                        )
                        ->orWhere('assignment_id', $this->request['search']);
                })
            )
            ->with([
                'evaluator',
                'student_assignment',
                'student',
                'resultExerciseScores'
            ])
            ->latest('id')
            ->lazy();
        // ->get()
        // ->map(function ($item) {
        //     return [
        //         $item['student_assignment']['enrollment']['enrollment_code'],
        //         $item['student']['full_name'],
        //         $item['student_assignment']['enrollment']['course']['course_name'],
        //         $item['student_assignment']['enrollment']['batch']['batch_date'] ?? null,
        //         $item['student_assignment']['assignment']['assignment_code'],
        //         $item['student_assignment']['assignment']['assignment_type'] === 0
        //             ? 'Subjective'
        //             : 'Written',
        //         $item['student_assignment']['assignment']['topic']['title'] ?? null,
        //         $item['plagiarism_result'],
        //         $item['submitted_date'],
        //         $item['evaluator']['first_name'] ?? null . ' ' . $item['evaluator']['last_name'],
        //         $item['evaluation_date']
        //     ];
        // });
    }

    private function checkEvaluationStatus($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    Rule::in([
                        'All',
                        'Evaluation Due',
                        'Evaluation OverDue',
                        'Evaluation Completed'
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private function checkAssignmentType($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    'integer',
                    Rule::in([
                        Assignment::TYPE_SUBJECTIVE,
                        Assignment::TYPE_WRITTEN
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private function checkBatchIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:course_batches,id']],
            [
                'ids.array' => 'Batch ids should be an array',
                'ids.*.exists' => 'Id should exist in the course batches'
            ]
        )->validate();

        return true;
    }
}
