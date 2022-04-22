<?php

namespace Modules\Student\Exports;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class StudentExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private StudentRepositoryInterface $studentRepo;
    protected $data;

    public function __construct(StudentRepositoryInterface $studentRepo, $data)
    {
        $this->studentRepo = $studentRepo;
        $this->data = $data;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->studentRepo->allWithSearchWithOutPagination($this->data['data'] ?? []);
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
            'Courses',
            'Packages',
            'enrollment_form_filled'
        ];
    }

    public function map($student): array
    {   $courseArr = [];
        $packageArr= [];
        
        $courses = $student->enrollments->map(fn($enrollment) => $enrollment->course->course_name);
        foreach($courses as $val){
            $courseArr[] = $val;
        }
        $Courses = implode(',',$courseArr);

        $packages = $student->enrollments->map(fn($enrollment) => $enrollment->package->name);
        foreach($packages as $val){
            $packageArr[] = $val;
        }
        $Packages = implode(',',$packageArr);
        return [
            $student->id,
            $student->full_name,
            $student->email,
            $student->phone,
            $student->address,
            $student->pin_code,
            $student->status,
            $Courses,
            $Packages,
            'N'
        ];
    }
}
