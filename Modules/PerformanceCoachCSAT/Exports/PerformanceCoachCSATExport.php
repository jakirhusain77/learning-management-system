<?php

namespace Modules\PerformanceCoachCSAT\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATForm;

class PerformanceCoachCSATExport implements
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
        return PerformanceCoachCSATForm::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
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
                            'performanceCoach',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('pcId')) && is_array(request('pcId')),
                fn (Builder $builder) => $builder->whereHas(
                    'performanceCoach',
                    function (Builder $builder) {
                        $builder->whereIn('id', request('pcId'));
                    }
                )
            )
            ->when(
                !is_null(request('up_rating')) &&
                    !is_null(request('down_rating')),
                fn (Builder $builder) => $builder->whereBetween('rating', [
                    request('down_rating'),
                    request('up_rating')
                ])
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
                    date('Y-m-d') . ' 23:59:59'
                ])
            )
            ->latest('id')
            ->with([
                'student',
                'performanceCoach',
                'performanceCoachCSATFormReasonMapping.performanceCoachCSATFormReason'
            ])
            ->get();
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Student Email',
            'Country Code',
            'Phone Number',
            'Performance Coach Name',
            'Rating',
            'Comments',
            'Other Opinion',
            'Reasons',
            'Student’s availability for taking calls'
        ];
    }

    public function map($row): array
    {
        $reasons = [];
        foreach (
            $row->performanceCoachCSATFormReasonMapping->map(
                fn (
                    $performanceCoachCSATFormReasonMapping
                ) => $performanceCoachCSATFormReasonMapping
                    ->performanceCoachCSATFormReason->question
            )
            as $item
        ) {
            $reasons[] = $item;
        }
        return [
            $row->student?->full_name,
            $row->student?->email,
            $row->student?->countryRelation?->phone_code,
            $row->student?->phone,
            $row->performanceCoach?->full_name,
            $row->rating,
            $row->comment,
            $row->other_option,
            implode(',', $reasons),
            getStudentWeeklyAvailability($row->student?->weekdayAvailability)
        ];
    }
}
