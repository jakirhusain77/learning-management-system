<?php

namespace Modules\Student\Jobs;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\LazyCollection;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Emails\StudentCSVCompletedMail;
use Modules\Student\Entities\Student;
use Modules\Student\Notifications\StudentCSVCompletedNotification;

class StudentCSVDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected User $user,
        protected array $request,
        protected array $data
    ) {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'students-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/students';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Student',
            'subject1' => 'Student CSV Export Started',
            'subject2' => 'Student CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Student Id',
            'Name',
            'Email',
            'Gender',
            'Mobile',
            'Address',
            'Pin Code',
            'Status',
            'Courses',
            'Packages',
            'Bootcamp',
            'enrollment_form_filled'
        ]);

        $this->getStudents()->each(function ($student) use ($handle) {
            $courseArr = [];
            $packageArr = [];
            $bootcampArr = [];

            $courses = $student->enrollments->map(
                fn($enrollment) => $enrollment?->course?->course_name
            );
            foreach ($courses as $val) {
                $courseArr[] = $val;
            }
            $Courses = implode(',', $courseArr);

            $packages = $student->enrollments->map(
                fn($enrollment) => $enrollment?->package?->name
            );
            foreach ($packages as $val) {
                $packageArr[] = $val;
            }
            $Packages = implode(',', $packageArr);
            $bootcamps = $student->enrollments->map(
                fn($enrollment) => $enrollment?->bootcamp_name
            );
            foreach ($bootcamps as $val) {
                $bootcampArr[] = $val;
            }
            $Bootcamp = implode(',', $bootcampArr);
            $enrollment_form_filled =
                $student->enrollment_form_filled_at != null ? 'Y' : 'N';

            // CHECK FOR SPECIFIC COURSE
            if (Arr::has($this->request, 'course_id')) {
                $courseArr = [];
                $Courses = '';
                foreach ($this->request['course_id'] as $value) {
                    $course = Course::where('id', $value)->first();
                    $enrollment = Enrollment::where('course_id', $value)
                        ->where('student_id', $student->id)
                        ->first();
                    if ($enrollment) {
                        $courseArr[] = $course->course_name;
                    }
                }
                $Courses = implode(',', $courseArr);
            }

            fputcsv($handle, [
                $student->id,
                $student->full_name,
                $student->email,
                $student->gender,
                $student->phone,
                $student->address,
                $student->pin_code,
                $student->status,
                $Courses,
                $Packages,
                $Bootcamp,
                $enrollment_form_filled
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
            new StudentCSVCompletedNotification($this->user, $s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new StudentCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getStudents(): LazyCollection
    {
        $data = collect($this->data);
        return Student::query()
            ->when(
                Arr::has($this->request, 'student_id'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', $this->request['student_id']);
                })
            )
            ->when(
                Arr::has($this->request, 'course_id') &&
                    $this->checkCourseIds($this->request['course_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn(
                            'course_id',
                            $this->request['course_id']
                        );
                    }
                )
            )
            ->when(
                Arr::has($this->request, 'package_id'),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) {
                        $query->whereHas('package', function ($query) {
                            $query->whereIn('id', $this->request['package_id']);
                        });
                    }
                )
            )
            ->when(
                Arr::has($this->request, 'batch_id'),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn(
                            'batch_id',
                            $this->request['batch_id']
                        );
                    }
                    // function ($query) {
                    //     $query->whereHas('batch', function ($query) {
                    //         $query->whereIn('id', request('batch_id'));
                    //     });
                    // }
                )
            )
            ->when(
                Arr::has($this->request, 'enrollment_form_filled'),
                function (Builder $builder) {
                    if ($this->request['enrollment_form_filled'] === 'Yes') {
                        $builder->whereNotNull('enrollment_form_filled_at');
                    } else {
                        $builder->whereNull('enrollment_form_filled_at');
                    }
                }
            )
            ->when(
                Arr::has($this->request, 'enrollment_created_date_from') &&
                    Arr::has($this->request, 'enrollment_created_date_to') &&
                    $this->checkEnrollmentDate([
                        'enrollment_created_date_to' =>
                            $this->request['enrollment_created_date_to'],
                        'enrollment_created_date_from' =>
                            $this->request['enrollment_created_date_from']
                    ]),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereBetween('created_at', [
                            Carbon::make(
                                $this->request['enrollment_created_date_from']
                            ),
                            Carbon::make(
                                $this->request['enrollment_created_date_to']
                            )?->addDay()
                        ]);
                    }
                )
            )
            ->when(
                Arr::has($this->request, 'enrollment_form_filled_date_from') &&
                    Arr::has(
                        $this->request,
                        'enrollment_form_filled_date_to'
                    ) &&
                    $this->checkEnrollmentFormFilledDate([
                        'enrollment_form_filled_date_to' =>
                            $this->request['enrollment_form_filled_date_to'],
                        'enrollment_form_filled_date_from' =>
                            $this->request['enrollment_form_filled_date_from']
                    ]),
                fn(Builder $builder) => $builder->whereBetween(
                    'enrollment_form_filled_at',
                    [
                        Carbon::make(
                            $this->request['enrollment_form_filled_date_from']
                        ),
                        Carbon::make(
                            $this->request['enrollment_form_filled_date_to']
                        )?->addDay()
                    ]
                )
            )
            ->when($this->checkQuestion(98, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(98, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 98, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 98, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(1, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(1, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 1, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 1, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(88, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(88, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 88, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 88, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(83, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(83, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 83, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 83, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(82, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(82, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 82, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 82, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(4, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(4, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 4, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 4, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(92, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(92, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 92, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 92, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(7, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(7, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 7, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 7, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(79, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(79, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 79, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 79, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(81, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(81, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 81, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 81, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(87, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(87, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 87, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 87, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(95, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(95, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 95, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 95, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(64, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(64, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 64, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 64, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(78, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(78, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 78, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 78, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(15, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(15, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 15, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 15, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(16, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(16, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 16, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 16, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(17, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(17, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 17, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 17, $question['options']);
                    }
                });
            })
            ->when(
                Arr::has($this->request, 'country'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->whereIn('country', $this->request['country']);
                })
            )
            ->when(
                Arr::has($this->request, 'state'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->whereIn('state', $this->request['state']);
                })
            )
            ->when(
                Arr::has($this->request, 'search'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', '=', $this->request['search'])
                        ->orWhere(
                            'reg_code',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'phone',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        );
                })
            )
            ->when(
                Arr::has($this->request, 'is_active') &&
                    $this->request['is_active'] == 1,
                fn(Builder $builder) => $builder->where('status', 1)
            )
            ->with(['enrollments'])
            ->latest('id')
            ->lazy();
    }

    /**
     * @param $question
     * @param Collection $data
     * @param $bool
     * @return mixed
     */
    private function checkQuestion($question, Collection $data, $bool): mixed
    {
        $filtered = $data->filter(function ($item) use ($question) {
            return $item['question_id'] == $question;
        });
        if ($bool === true) {
            return $filtered->first();
        }
        return count($filtered->all());
    }

    /**
     * @param Builder $query
     * @param $questionId
     * @param $options
     * @return void
     */
    function whereWithOr(Builder $query, $questionId, $options): void
    {
        $query
            ->where('question_id', $questionId)
            ->whereJsonContains('answer', $options[0]);
        foreach ($options as $item) {
            $query->orWhereJsonContains('answer', $item);
        }
    }

    private function whereWithAnd(Builder $query, $questionId, $options)
    {
        $query->where('question_id', '=', $questionId);
        foreach ($options as $item) {
            $query->whereJsonContains('answer', $item);
        }
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkEnrollmentFormFilledDate($data): bool
    {
        $validated = Validator::make($data, [
            'enrollment_form_filled_date_from' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ],
            'enrollment_form_filled_date_to' => [
                'required',
                'date',
                'date_format:Y-m-d',
                'after:enrollment_form_filled_date_from'
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkEnrollmentDate($data): bool
    {
        $validated = Validator::make($data, [
            'enrollment_created_date_from' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ],
            'enrollment_created_date_to' => [
                'required',
                'date',
                'date_format:Y-m-d',
                'after:enrollment_created_date_from'
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkCourseIds($data): bool
    {
        $validated = Validator::make(
            ['course_id' => $data],
            [
                'course_id' => ['array'],
                'course_id.*' => ['required_with:ids', 'exists:courses,id']
            ]
        )->validate();

        return true;
    }
}
