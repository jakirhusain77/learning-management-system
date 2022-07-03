<?php

namespace Modules\Enrollment\Exports;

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
        private EnrollmentRepositoryInterface $enrollmentRepo
    ) {
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->enrollmentRepo->allWithSearchWithOutPagination(
            relations: ['student', 'course', 'batch']
        );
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
