<?php

namespace Modules\Result\Exports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Assignment\Entities\Assignment;
use Modules\Result\Entities\Result;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;

class ResultExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    public function __construct()
    {
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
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
                !is_null(request('evaluator')),
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    request('evaluator')
                )
            )
            ->when(
                !is_null(request('evaluation_status')) &&
                    $this->checkEvaluationStatus(request('evaluation_status')),
                function (Builder $builder) {
                    if (request('evaluation_status') === 'Evaluation OverDue') {
                        $builder
                            ->where('status', '=', Result::ACTIVE)
                            ->whereDate(
                                'evaluation_due_date',
                                '<',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        request('evaluation_status') === 'Evaluation Due'
                    ) {
                        $builder
                            ->where('status', '=', Result::ACTIVE)
                            ->whereDate(
                                'evaluation_due_date',
                                '>',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        request('evaluation_status') === 'Evaluation Completed'
                    ) {
                        $builder->where('status', '=', Result::EVALUATED);
                    }
                }
            )
            ->when(
                request('student'),
                fn(Builder $builder) => $builder->where(
                    'student_id',
                    '=',
                    request('student')
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function ($query) {
                            $query->whereHas('enrollment', function ($query) {
                                $query->whereRelation(
                                    'course',
                                    'id',
                                    '=',
                                    request('course_id')
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                !is_null(request('assignment_type')) &&
                    $this->checkAssignmentType(request('assignment_type')),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function (Builder $query) {
                            $query->whereRelation(
                                'assignment',
                                'assignment_type',
                                '=',
                                request('assignment_type')
                            );
                        }
                    )
                )
            )
            ->when(
                !is_null(request('batch_ids')) &&
                    $this->checkBatchIds(request('batch_ids')),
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
                                        request('batch_ids')
                                    )
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                request('student') && request('student') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'student',
                    'id',
                    '=',
                    request('student')
                )
            )
            ->when(!is_null(request('submitted_date_from')), function (
                Builder $builder
            ) {
                $submittedDateFrom = Carbon::make(
                    request('submitted_date_from')
                )
                    ?->subDay()
                    ->format('Y-m-d');
                if (!is_null(request('submitted_date_to'))) {
                    $submittedDateTo = Carbon::make(
                        request('submitted_date_to')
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
                !is_null(request('submitted_date_to')) &&
                    !request('submitted_date_from'),
                fn(Builder $builder) => $builder->where(
                    'submitted_date',
                    '<',
                    Carbon::make(request('submitted_date_to'))
                        ?->addDay()
                        ->format('Y-m-d')
                )
            )
            ->when(!is_null(request('evaluation_date_from')), function (
                Builder $builder
            ) {
                $submittedDateFrom = Carbon::make(
                    request('evaluation_date_from')
                )
                    ?->subDay()
                    ->format('Y-m-d');
                if (!is_null(request('evaluation_date_to'))) {
                    $submittedDateTo = Carbon::make(
                        request('evaluation_date_to')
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
                !is_null(request('evaluation_date_to')) &&
                    !request('evaluation_date_from'),
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<',
                    Carbon::make(request('evaluation_date_to'))
                        ?->addDays()
                        ->format('Y-m-d')
                )
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->whereRelation(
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
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereHas(
                                'assignment',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'topic',
                                    'title',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'assignment',
                                'topic_id',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'assignment',
                                'assignment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'enrollment',
                                'enrollment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhere('assignment_id', request('search'));
                })
            )
            ->with(['evaluator', 'student_assignment', 'student'])
            ->latest()
            ->get();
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

    public function headings(): array
    {
        return [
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
            'Evaluation Date'
        ];
    }

    public function map($row): array
    {
        return [
            $row->student_assignment->enrollment->enrollment_code,
            $row->student->full_name,
            $row->student_assignment->enrollment->course->course_name,
            $row->student_assignment->enrollment->batch?->batch_date,
            $row->student_assignment->assignment->assignment_code,
            $row->student_assignment->assignment->assignment_type === 0
                ? 'Subjective'
                : 'Written',
            $row->student_assignment->assignment->topic?->title,
            $row->plagiarism_result,
            $row->submitted_date,
            $row->evaluator?->first_name . ' ' . $row->evaluator?->last_name,
            $row->evaluation_date
        ];
    }
}
