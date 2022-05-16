<?php

namespace Modules\Evaluator\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;

class EvaluatorExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private EvaluatorRepositoryInterface $evaluatorRepo;

    public function __construct(EvaluatorRepositoryInterface $evaluatorRepo)
    {
        $this->evaluatorRepo = $evaluatorRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->evaluatorRepo->allWithSearchWithOutPagination(
            // relations: ['student']
        );
    }

    public function headings(): array
    {
        return [
            'Evaluator Name',
            'Total Assignments',
            'Pending Assignments',
            'Backlog Assignments'
        ];
    }

    public function map($evaluator): array
    {   
        // $data = [];
        // $reasons =$evaluatorCSAT->evaluatorCSATFormReasonMaping->map(fn($evaluatorCSATFormReasonMaping) => $evaluatorCSATFormReasonMaping->evaluatorCSATFormReason->question);
        // foreach($reasons as $reason){
        //     $data[] = $reason; 
        // }
        // $data1 = implode(',', $data);

        return [
            $evaluator->full_name,
            count($evaluator->evaluator_listing),
            count($evaluator->evaluator_listing->where('is_email_sent', '=', 0)->whereBetween(
                'submitted_date', [
                    date(
                        'Y-m-d',
                        strtotime('-' . 7 . ' day')
                    ),
                    date('Y-m-d')." 23:59:59"
                ]
            )),
            count($evaluator->evaluator_listing->where(
                'submitted_date',
                '<=',
                date(
                    'Y-m-d',
                    strtotime(
                        '-' . 7 . ' day'
                    )
                ) . ' 23:59:59'
            )->where('is_email_sent', '=', 0))
            // $evaluatorCSAT->student->full_name,
            // $evaluatorCSAT->evaluator->full_name,
            // $evaluatorCSAT->rating,
            // $evaluatorCSAT->result->student_assignment->assignment->assignment_code,
            // $evaluatorCSAT->result->student_assignment->enrollment->course->course_name,
            // $evaluatorCSAT->result->student_assignment->enrollment->batch->batch_date,
            // $evaluatorCSAT->result->student_assignment->enrollment->package->name,
            // $evaluatorCSAT->comment,
            // $evaluatorCSAT->other_option,
            // $data1
        ];
    }
}
