<?php

namespace Modules\ClassCSAT\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormRepositoryInterface;

class ClassCSATExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private ClassCSATFormRepositoryInterface $classCSATFormRepo;

    public function __construct(ClassCSATFormRepositoryInterface $classCSATFormRepo)
    {
        $this->classCSATFormRepo = $classCSATFormRepo;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->classCSATFormRepo->graphSearch();
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Rating',
            // 'Course',
            // 'Batch',
            // 'Package',
            'Other',
            'Comment',
            'Reasons',
            'Created Date'
           
        ];
    }

    public function map($csat): array
    {   $data = [];
        $reasons =$csat->classCSATFormReasonMaping->map(fn($classCSATFormReasonMaping) => $classCSATFormReasonMaping->classCSATFormReason->question);
        foreach($reasons as $reason){
            $data[] = $reason; 
        }
        $data1 = implode(',', $data);
        
        return [
            $csat->student->full_name,
            $csat->rating,
            // $csat->class_occurance_date->classes->classCourse->map(function($cc){
            //     return $cc->course->only('id', 'course_name');
            // }),
            // $csat->class_occurance_date->classes->classCourse->map(function($cc){
            //     return $cc->classCourseBatch->map(function($ccb){
            //         return $ccb->batch->only('id', 'batch_date');
            //     });
            // }),
            // $csat->class_occurance_date->classes->classPackage->map(function($cp){
            //     return $cp->package->only('name');
            // }),
            // $csat->batch->batch_date,
            // $csat->package->name,
            $csat->other_opinion,
            $csat->comment,
            $data1,
            $csat->created_at,

        ];
    }
}
