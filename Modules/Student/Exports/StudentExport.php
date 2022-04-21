<?php

namespace Modules\Student\Exports;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Resources\StudentIndexResource;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class StudentExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private StudentRepositoryInterface $studentRepo;

    public function __construct(StudentRepositoryInterface $studentRepo)
    {
        $this->studentRepo = $studentRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->studentRepo->allWithSearchWithOutPagination($data['data'] ?? []);
    }

    public function headings(): array
    {
        return [
            'Student Id',
            'Name',
            'Email',
            'Mobile',
            'Address',
            'Pin Code',
            'Status',
            // 'Courses',
            // 'Batches',
            'enrollment_form_filled'
        ];
    }

    public function map($student): array
    {
        return [
          
            $student->id,
            $student->full_name,
            $student->email,
            $student->phone,
            $student->address,
            $student->pin_code,
            $student->status,
            // $student->enrollments->course->course_id,
            // $student->courses->course_name,
            // $student->bootcamp?->name,
            'N'
        ];
    }
}
