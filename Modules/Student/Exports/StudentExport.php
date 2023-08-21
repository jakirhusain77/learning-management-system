<?php

namespace Modules\Student\Exports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Student\Entities\Student;

class StudentExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    protected $data;
    protected $hello;

    public function __construct($data, $hello)
    {
        $this->data = $data;
        $this->hello = $hello;
    }

    /**
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        $data = collect($this->data);
        return Student::query()
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', request('student_id'));
                })
            )
            ->when(
                !is_null(request('course_id')) &&
                $this->checkCourseIds(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn('course_id', request('course_id'));
                    }
                )
            )
             ->when(
                !is_null(request('course_id') ?? null) &&
                    !is_null(request('batch_id') ?? null) &&
                    !is_null(request('enrollment_status') ?? null) &&
                    $this->checkCourseIds(request('course_id')),
                fn (Builder $builder) => $builder->whereHas(
                    'enrollments',
                     function (Builder $builder) {
                        $builder->whereIn('course_id', request('course_id'))
                        ->whereIn('batch_id', request('batch_id'))
                        ->whereIn('status', request('enrollment_status'));
                    }
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) {
                        $query->whereHas('package', function ($query) {
                            $query->whereIn('id', request('package_id'));
                        });
                    }
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn('batch_id', request('batch_id'));
                    }
                // function ($query) {
                //     $query->whereHas('batch', function ($query) {
                //         $query->whereIn('id', request('batch_id'));
                //     });
                // }
                )
            )
            ->when(!is_null(request('enrollment_form_filled')), function (
                Builder $builder
            ) {
                if (request('enrollment_form_filled') === 'Yes') {
                    $builder->whereNotNull('enrollment_form_filled_at');
                } else {
                    $builder->whereNull('enrollment_form_filled_at');
                }
            })
            ->when(
                !is_null(request('enrollment_created_date_from')) &&
                !is_null(request('enrollment_created_date_to')) &&
                $this->checkEnrollmentDate([
                    'enrollment_created_date_to' => request(
                        'enrollment_created_date_to'
                    ),
                    'enrollment_created_date_from' => request(
                        'enrollment_created_date_from'
                    )
                ]),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereBetween('created_at', [
                            Carbon::make(
                                request('enrollment_created_date_from')
                            ),
                            Carbon::make(
                                request('enrollment_created_date_to')
                            )?->addDay()
                        ]);
                    }
                )
            )
            ->when(
                !is_null(request('enrollment_form_filled_date_from')) &&
                !is_null(request('enrollment_form_filled_date_to')) &&
                $this->checkEnrollmentFormFilledDate([
                    'enrollment_form_filled_date_to' => request(
                        'enrollment_form_filled_date_to'
                    ),
                    'enrollment_form_filled_date_from' => request(
                        'enrollment_form_filled_date_from'
                    )
                ]),
                fn(Builder $builder) => $builder->whereBetween(
                    'enrollment_form_filled_at',
                    [
                        Carbon::make(
                            request('enrollment_form_filled_date_from')
                        ),
                        Carbon::make(
                            request('enrollment_form_filled_date_to')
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
                !is_null(request('country')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->whereIn('country', request('country'));
                })
            )
            ->when(
                !is_null(request('state')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->whereIn('state', request('state'));
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', '=', request('search'))
                        ->orWhere('reg_code', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('full_name', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('email', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('phone', 'LIKE', '%' . request('search') . '%');
                })
            )
            ->when(
                !is_null(request('is_active')) && request('is_active') == 1,
                fn(Builder $builder) => $builder->where('status', 1)
            )
            ->with(['enrollments'])
            ->latest()
            ->get();

        // return $this->studentRepo->allWithSearchWithOutPagination(
        //     $this->data['data'] ?? []
        // );
    }

    public function headings(): array
    {
        return [
            'Student Id',
            'Name',
            'Email',
            'Mobile',
            'Address',
            'Pin Code',
            'Status',
            'Courses',
            'Packages',
            'Bootcamp',
            'enrollment_form_filled',
        ];
    }

    public function map($student): array
    {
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
        $enrollment_form_filled = $student->enrollment_form_filled_at != null ? 'Y' : 'N';
        return [
            $student->id,
            $student->full_name,
            $student->email,
            $student->phone,
            $student->address,
            $student->pin_code,
            $student->status,
            $Courses,
            $Packages,
            $Bootcamp,
            $enrollment_form_filled,
        ];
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
