<?php

namespace Modules\ClassCSAT\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormRepositoryInterface;

class ClassCSATExport implements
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
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return ClassCSATForm::query()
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
                        ->orWhereHas(
                            'class_occurance_date',
                            fn (Builder $query) => $query->whereHas(
                                'classes',
                                fn (Builder $query) => $query->whereHas(
                                    'classCourse',
                                    fn (Builder $query) => $query->whereHas(
                                        'course',
                                        fn (Builder $query) => $query->where(
                                            'course_name',
                                            'LIKE',
                                            '%' . request('search') . '%'
                                        )
                                    )
                                )
                            )
                        )
                        ->orWhereHas(
                            'class_occurance_date',
                            fn (Builder $query) => $query->whereHas(
                                'classes',
                                fn (Builder $query) => $query->whereHas(
                                    'classPackage',
                                    fn (Builder $query) => $query->whereHas(
                                        'package',
                                        fn (Builder $query) => $query->where(
                                            'name',
                                            'LIKE',
                                            '%' . request('search') . '%'
                                        )
                                    )
                                )
                            )
                        )
                        ->orWhereHas(
                            'class_occurance_date',
                            fn (Builder $query) => $query->whereHas(
                                'classes',
                                fn (Builder $query) => $query->whereHas(
                                    'classCourse',
                                    fn (Builder $query) => $query->whereHas(
                                        'classCourseBatch',
                                        fn (Builder $query) => $query->whereHas(
                                            'batch',
                                            fn (Builder $query) => $query->where(
                                                'batch_date',
                                                'LIKE',
                                                '%' . request('search') . '%'
                                            )
                                        )
                                    )
                                )
                            )
                        )
                        ->orWhereHas(
                            'class_occurance_date',
                            fn (Builder $query) => $query->whereRelation(
                                'classes',
                                'id',
                                request('search')
                            )
                        );
                })
            )
            ->when(
                !is_null(request('course_id')),
                fn (Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn (Builder $query) => $query->whereHas(
                        'classes',
                        fn (Builder $query) => $query->whereHas(
                            'classCourse',
                            fn (Builder $query) => $query->whereHas(
                                'course',
                                fn (Builder $query) => $query->whereIn(
                                    'id',
                                    request('course_id')
                                )
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn (Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn (Builder $query) => $query->whereHas(
                        'classes',
                        fn (Builder $query) => $query->whereHas(
                            'classCourse',
                            fn (Builder $query) => $query->whereHas(
                                'classCourseBatch',
                                fn (Builder $query) => $query->whereHas(
                                    'batch',
                                    fn (Builder $query) => $query->whereIn(
                                        'id',
                                        request('batch_id')
                                    )
                                )
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn (Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn (Builder $query) => $query->whereHas(
                        'classes',
                        fn (Builder $query) => $query->whereHas(
                            'classPackage',
                            fn (Builder $query) => $query->whereHas(
                                'package',
                                fn (Builder $query) => $query->whereIn(
                                    'id',
                                    request('package_id')
                                )
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('class_id')),
                fn (Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn (Builder $query) => $query->whereRelation(
                        'classes',
                        'id',
                        request('class_id')
                    )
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
            ->latest()
            ->get();
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Student Email',
            'Phone Number',
            'Rating',
            // 'Course',
            // 'Batch',
            // 'Package',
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
        $reasons = $csat->classCSATFormReasonMaping->map(fn ($classCSATFormReasonMaping) => $classCSATFormReasonMaping->classCSATFormReason->question);
        foreach ($reasons as $reason) {
            $data[] = $reason;
        }
        $data1 = implode(',', $data);

        return [
            dd(
            $csat->student->full_name,
            $csat->student->email,
            $csat->student?->countryRelation?->phone_code,
            $csat->student->phone,
            $csat->rating,
            // $csat->class_occurance_date->classes->classCourse->map(function($cc){
            //     return $cc->course->only('id', 'course_name');
            // }),
            // $csat->class_occurance_date->classes->classCourse->map(function($cc){
            //     return $cc->classCourseBatch->map(function($ccb){
            //         return $ccb->batch->only('id', 'batch_date');
            //     });
            // }),
            // $csat->class_occurance_date->classes->classPackage->map(function($cp){
            //     return $cp->package->only('name');
            // }),
            // $csat->batch->batch_date,
            // $csat->package->name,
            $csat->other_opinion,
            $csat->comment,
            $data1,
            $csat->created_at,
            getStudentWeeklyAvailability($csat->student->weekdayAvailability)
            )
        ];
    }
}
