<?php

namespace Modules\CourseCompletionMaster\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;

class CourseCompletionMasterExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private CourseCompletionMasterRepositoryInterface $courseCompletionMasterRepo;

    public function __construct(CourseCompletionMasterRepositoryInterface $courseCompletionMasterRepo)
    {
        $this->courseCompletionMasterRepo = $courseCompletionMasterRepo;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->courseCompletionMasterRepo->allWithoutPaginationWithSearch();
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
