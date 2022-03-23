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

    private EnrollmentRepositoryInterface $enrollmentRepo;

    public function __construct(EnrollmentRepositoryInterface $enrollmentRepo)
    {
        $this->enrollmentRepo = $enrollmentRepo;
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

    public function map($enrollment): array
    {
        return [
            $enrollment->enrollment_code,
            $enrollment->student->full_name,
            $enrollment->student->email,
            $enrollment->student->phone,
            $enrollment->course->course_name,
            $enrollment->batch?->batch_date,
            $enrollment->status === Enrollment::ACTIVE ? 'ACTIVE' : 'DEACTIVE'
        ];
    }
}
