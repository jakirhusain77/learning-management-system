<?php

namespace Modules\CourseCompletionMaster\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;

class CourseCompletionMasterExport implements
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
        return Enrollment::query()
            ->where('status', Enrollment::ACTIVE)
            ->whereNotNull('batch_id')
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
                !is_null(request('enrollment_code')),
                fn(Builder $builder) => $builder->whereIn(
                    'enrollment_code',
                    request('enrollment_code')
                )
            )
            ->when(
                !is_null(request('course_category')),
                fn(Builder $builder) => $builder->whereHas(
                    'course',
                    function (Builder $builder) {
                        $builder->whereIn('course_category_id', request('course_category'));
                    }
                )
            )
            ->when(
                !is_null(request('max_percent')) &&
                !is_null(request('min_percent')),
                fn(Builder $builder) => $builder->whereBetween(
                    'current_percent',
                    [request('min_percent'), request('max_percent')]
                )
            )
            ->when(
                !is_null(request('start_date')) &&
                !is_null(request('end_date')),
                fn(Builder $builder) => $builder->whereBetween(
                    'created_at',
                    [request('start_date') . " 00:00:00", request('end_date') . ' 23:59:59']
                )
            )
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'student_id',
                    request('student_id')
                )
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
            'Course',
            'Batch',
            'Passing Percentage',
            // 'Other',
            // 'Comment',
            // 'Reasons',
            // 'Created Date'
           
        ];
    }

    public function map($courseCompletionMaster): array
    {   
        return [

            $courseCompletionMaster->enrollment_code,
            $courseCompletionMaster->student->full_name,
            $courseCompletionMaster->student->email,
            $courseCompletionMaster->student->phone,
            $courseCompletionMaster->student->phone,
            $courseCompletionMaster->course->course_name,
            $courseCompletionMaster->batch->batch_date,
            $courseCompletionMaster->current_percent

        ];
    }
}
