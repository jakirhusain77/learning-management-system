<?php

namespace Modules\NPS\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

class NPSExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private NPSFormRepositoryInterface $NPSFormRepo;

    public function __construct(NPSFormRepositoryInterface $NPSFormRepo)
    {
        $this->NPSFormRepo = $NPSFormRepo;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->NPSFormRepo->allWithoutPaginationSearch();
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Survey Type',
            'Rating',
            'Course',
            'Batch',
            'Experience',
            'Suggestion',
            'Reasons',
            'Created Date'
           
        ];
    }

    public function map($nps): array
    {   $data = [];
        $reasons =$nps->NPSFormReasonsMapping->map(fn($NPSFormReasonsMapping) => $NPSFormReasonsMapping->NPSFormReason->question);
        foreach($reasons as $reason){
            $data[] = $reason; 
        }
        $data1 = implode(',', $data);
        
        return [
            $nps->student->full_name,
            $nps->survey_type,
            $nps->rating,
            $nps->course->course_name,
            $nps->batch->batch_date,
            $nps->experience,
            $nps->suggestions,
            $data1,
            $nps->created_at,

        ];
    }
}
