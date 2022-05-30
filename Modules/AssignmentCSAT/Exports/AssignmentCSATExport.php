<?php

namespace Modules\AssignmentCSAT\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormRepositoryInterface;

class AssignmentCSATExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private AssignmentCSATFormRepositoryInterface $AssignmentCSATFormRepo;

    public function __construct(AssignmentCSATFormRepositoryInterface $AssignmentCSATFormRepo)
    {
        $this->AssignmentCSATFormRepo = $AssignmentCSATFormRepo;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->AssignmentCSATFormRepo->graphSearch();
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Rating',
            'Course',
            'Batch',
            'Package',
            'Other',
            'Comment',
            'Reasons',
            'Created Date'
           
        ];
    }

    public function map($csat): array
    {   $data = [];
        $reasons =$csat->assignmentCSATFormReasonsMapping->map(fn($assignmentCSATFormReasonsMapping) => $assignmentCSATFormReasonsMapping->assignmentCSATFormReasons->question);
        foreach($reasons as $reason){
            $data[] = $reason; 
        }
        $data1 = implode(',', $data);
        
        return [
            $csat->student->full_name,
            $csat->rating,
            $csat->course->course_name,
            $csat->batch?->batch_date,
            $csat->package?->name,
            $csat->other,
            $csat->comment,
            $data1,
            $csat->created_at,

        ];
    }
}
