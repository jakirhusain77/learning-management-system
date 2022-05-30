<?php

namespace Modules\EvaluatorCSAT\Exports;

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

    private EvaluatorCSATFormRepositoryInterface $evaluatorCSATRepo;

    public function __construct(EvaluatorCSATFormRepositoryInterface $evaluatorCSATRepo)
    {
        $this->evaluatorCSATRepo = $evaluatorCSATRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->evaluatorCSATRepo->allWithSearchWithOutPagination(
            relations: ['student']
        );
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Evaluator Name',
            'Rating',
            'Assignment Id',
            'Course',
            'Batch Name',
            'Package',
            'Comments',
            'Other Opinion',
            'Reasons'
        ];
    }

    public function map($evaluatorCSAT): array
    {   
        $data = [];
        $reasons =$evaluatorCSAT->evaluatorCSATFormReasonMaping->map(fn($evaluatorCSATFormReasonMaping) => $evaluatorCSATFormReasonMaping->evaluatorCSATFormReason->question);
        foreach($reasons as $reason){
            $data[] = $reason; 
        }
        $data1 = implode(',', $data);

        return [
            $evaluatorCSAT->student->full_name,
            $evaluatorCSAT->evaluator->full_name,
            $evaluatorCSAT->rating,
            $evaluatorCSAT->result->student_assignment->assignment->assignment_code,
            $evaluatorCSAT->result->student_assignment->enrollment->course->course_name,
            $evaluatorCSAT->result->student_assignment->enrollment->batch?->batch_date,
            $evaluatorCSAT->result->student_assignment->enrollment->package?->name,
            $evaluatorCSAT->comment,
            $evaluatorCSAT->other_option,
            $data1
        ];
    }
}
