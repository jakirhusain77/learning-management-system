<?php

namespace Modules\Result\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;

class ResultExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private ResultRepositoryInterface $resultRepo;

    public function __construct(ResultRepositoryInterface $resultRepo)
    {
        $this->resultRepo = $resultRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->resultRepo->allWithSearchWithOutPagination(
            relations: ['evaluator', 'student_assignment', 'student']
        );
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
