<?php

namespace Modules\Enrollment\Exports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;

class EnrollmentExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    public function __construct(
        // private EnrollmentRepositoryInterface $enrollmentRepo
    ) {
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        // return $this->enrollmentRepo->allWithSearchWithOutPagination(
        //     relations: ['student', 'course', 'batch']
        // );

        return Enrollment::query()
                    ->when(
                        !is_null(request('course_batch_id')),
                        fn(Builder $builder) => $builder->whereIn(
                            'batch_id',
                            request('course_batch_id')
                        )
                    )
                    ->when(
                        request('date_from') && request('date_from') !== '',
                        function (Builder $builder) {
                            $dateFrom = Carbon::make(request('date_from'));
                            if (request('date_to') && request('date_to') !== '') {
                                $dateTo = Carbon::make(request('date_to'));
                                return $builder->whereBetween('created_at', [
                                    $dateFrom,
                                    $dateTo?->addDays()
                                ]);
                            }

                            return $builder->where('created_at', '>', $dateFrom);
                        }
                    )
                    ->when(
                        request('date_to') &&
                            request('date_to') !== '' &&
                            !request('date_from'),
                        fn(Builder $builder) => $builder->where(
                            'created_at',
                            '<',
                            Carbon::make(request('date_to'))?->addDays()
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
                    ->when(
                        !is_null(request('status')),
                        fn(Builder $builder) => $builder->where(
                            'status',
                            request('status')
                        )
                    )
                    ->when(
                        !is_null(request('bootcamp_name')),
                        fn(Builder $builder) => $builder->whereIn(
                            'bootcamp_id',
                            request('bootcamp_name')
                        )
                    )
                    ->when(
                        !is_null(request('enrollment_type')) &&
                            request('enrollment_type') == Enrollment::NORMAL_ENROLLMENT,
                        fn(Builder $builder) => $builder
                            ->whereNull('package_id')
                            ->whereNull('bootcamp_id')
                            ->whereNull('bootcamp_name')
                    )
                    ->when(
                        !is_null(request('enrollment_type')) &&
                            request('enrollment_type') ==
                                Enrollment::PACKAGE_ENROLLMENT,
                        fn(Builder $builder) => $builder
                            ->whereNotNull('package_id')
                            ->whereNull('batch_id')
                            ->whereNull('bootcamp_id')
                            ->whereNull('bootcamp_name')
                    )
                    ->when(
                        !is_null(request('enrollment_type')) &&
                            request('enrollment_type') ==
                                Enrollment::PACKAGE_BATCH_ENROLLMENT,
                        fn(Builder $builder) => $builder
                            ->whereNotNull('package_id')
                            ->whereNotNull('batch_id')
                            ->whereNull('bootcamp_id')
                            ->whereNull('bootcamp_name')
                    )
                    ->when(
                        !is_null(request('enrollment_type')) &&
                            request('enrollment_type') ==
                                Enrollment::BOOTCAMP_ENROLLMENT,
                        fn(Builder $builder) => $builder
                            ->whereNull('package_id')
                            ->whereNotNull('bootcamp_id')
                            ->whereNotNull('bootcamp_name')
                    )
                    ->when(
                        !is_null(request('search')),
                        fn(Builder $builder) => $builder->where(function ($query) {
                            $query
                                ->where(
                                    'enrollment_code',
                                    'like',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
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
                                    'student',
                                    'phone',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'package',
                                    'name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                        })
                    )
                    ->with(['student', 'course', 'batch'])
                    ->withSum(
                        'studentAssignments as total_exercises',
                        'number_of_exercises'
                    )
                    ->latest()
                    ->get();


    }

    public function headings(): array
    {
        return [
            'Enrollment Code',
            'Student Name',
            'Student Email',
            'Student Phone',
            'Course Name',
            'Batch',
            'Status'
        ];
    }

    public function map($row): array
    {
        return [
            $row->enrollment_code,
            $row->student->full_name,
            $row->student->email,
            $row->student->phone,
            $row->course->course_name,
            $row->batch?->batch_date,
            $row->status === Enrollment::ACTIVE ? 'ACTIVE' : 'DEACTIVE'
        ];
    }
}
