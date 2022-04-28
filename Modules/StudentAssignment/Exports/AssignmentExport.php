<?php

namespace Modules\StudentAssignment\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;

class AssignmentExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private StudentAssignmentRepositoryInterface $studentAssignmentRepo;

    public function __construct(
        StudentAssignmentRepositoryInterface $studentAssignmentRepo
    ) {
        $this->studentAssignmentRepo = $studentAssignmentRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->studentAssignmentRepo->allWithSearchWithOutPagination(
            relations: ['enrollment', 'assignment']
        );
    }

    public function headings(): array
    {
        return [
            'Enrollment Code',
            'Student Name',
            'Course Name',
            'Topic',
            'Batch',
            'Status'
        ];
    }

    public function map($studentAssignment): array
    {
        return [
            $studentAssignment->enrollment->enrollment_code,
            $studentAssignment->enrollment->student->full_name,
            $studentAssignment->enrollment->course->course_name,
            $studentAssignment->assignment->topic->title,
            $studentAssignment->enrollment->batch?->batch_date,
            $studentAssignment->status === StudentAssignment::STATUS_ACTIVE
                ? 'ACTIVE'
                : 'DEACTIVE'
        ];
    }
}
