<?php

namespace Modules\EvaluatorCSAT\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

class EvaluatorCSATExport implements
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
        return EvaluatorCSATForm::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'evaluator',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('evaluator_id')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'evaluator',
                            'id',
                            'LIKE',
                            request('evaluator_id') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('batch_id')),
                fn (Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment',
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereHas('batch', function ($query) {
                                        $query->whereIn('id', request('batch_id'));
                                    });
                                });
                            }
                        );
                    }
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn (Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment',
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereRelation(
                                        'package',
                                        'id',
                                        '=',
                                        request('package_id')
                                    );
                                });
                            }
                        );
                    }
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn (Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment',
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereHas('course', function ($query) {
                                        $query->whereIn('id', request('course_id'));
                                    });
                                });
                            }
                        );
                    }
                )
            )
            ->when(
                !is_null(request('up_rating')) && !is_null(request('down_rating')),
                fn (Builder $builder) => $builder->whereBetween(
                    'rating',
                    [
                        request('down_rating'),
                        request('up_rating')
                    ]
                )
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn (Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    date(
                        'Y-m-d',
                        strtotime(
                            '-' . request('historical_date_range') . ' day'
                        )
                    ) . ' 23:59:59'
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn (Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d') . " 23:59:59"
                ])
            )
            ->with(['student'])
            ->latest()
            ->get();
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Student Email',
            'Country Code',
            'Phone Number',
            'Evaluator Name',
            'Rating',
            'Assignment Code',
            'Assignment Id',
            'Course',
            'Batch Name',
            'Package',
            'Comments',
            'Other Opinion',
            'Reasons',
            'Student’s availability for taking calls',
            'Created At'
        ];
    }

    public function map($evaluatorCSAT): array
    {
        $data = [];
        $reasons = $evaluatorCSAT->evaluatorCSATFormReasonMaping->map(fn ($evaluatorCSATFormReasonMaping) => $evaluatorCSATFormReasonMaping->evaluatorCSATFormReason->question);
        foreach ($reasons as $reason) {
            $data[] = $reason;
        }
        $data1 = implode(',', $data);

        return [
            $evaluatorCSAT->student->full_name,
            $evaluatorCSAT->student->email,
            $evaluatorCSAT->student?->countryRelation?->phone_code,
            $evaluatorCSAT->student->phone,
            $evaluatorCSAT->evaluator->full_name,
            $evaluatorCSAT->rating,
            $evaluatorCSAT->result->student_assignment->assignment->assignment_code,
            $evaluatorCSAT->result->student_assignment->id,
            $evaluatorCSAT->result->student_assignment->enrollment->course->course_name,
            $evaluatorCSAT->result->student_assignment->enrollment->batch?->batch_date,
            $evaluatorCSAT->result->student_assignment->enrollment->package?->name,
            $evaluatorCSAT->comment,
            $evaluatorCSAT->other_option,
            $data1,
            getStudentWeeklyAvailability($evaluatorCSAT->student->weekdayAvailability),
            $evaluatorCSAT->created_at
        ];
    }
}
