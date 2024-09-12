<?php

namespace Modules\AssignmentCSAT\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormRepositoryInterface;

class AssignmentCSATExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    /**
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return AssignmentCSATForm::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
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
                            'course',
                            'course_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'batch',
                            'batch_date',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('down_rating')) &&
                    !is_null(request('up_rating')),
                fn(Builder $builder) => $builder->whereBetween('rating', [
                    request('down_rating'),
                    request('up_rating')
                ])
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn(Builder $builder) => $builder->where(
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
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d') . ' 23:59:59'
                ])
            )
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
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'package_id',
                    request('package_id')
                )
            )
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
            'Rating',
            'Course',
            'Batch',
            'Package',
            'Other',
            'Comment',
            'Reasons',
            'Created Date',
            'Student’s availability for taking calls'
        ];
    }

    public function map($csat): array
    {
        $data = [];
        $reasons = $csat->assignmentCSATFormReasonsMapping
            ->map(
                fn($assignmentCSATFormReasonsMapping) =>
                $assignmentCSATFormReasonsMapping->assignmentCSATFormReasons->question
            );
        foreach ($reasons as $reason) {
            $data[] = $reason;
        }
        $data1 = implode(',', $data);

        return [
            $csat->student->full_name,
            $csat->student->email,
            $csat->student?->countryRelation?->phone_code,
            $csat->student->phone,
            $csat->rating,
            $csat->course->course_name,
            $csat->batch?->batch_date,
            $csat->package?->name,
            $csat->other,
            $csat->comment,
            $data1,
            $csat->created_at,
            getStudentWeeklyAvailability($csat->student->weekdayAvailability)
        ];
    }
}
