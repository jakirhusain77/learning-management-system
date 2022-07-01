<?php

namespace Modules\Student\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class StudentExportWithEnrollmentForm implements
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
        return $this->studentRepo->allWithSearchWithOutPagination(
            $this->data['data'] ?? []
        );
    }

    public function headings(): array
    {
        $questions = EnrollmentQuestion::orderBy('id')->get();
        $headingsArray = [
            'Student Id',
            'Name',
            'Email',
            'Mobile',
            'Courses',
            'Batches',
            'enrollment_form_filled',
        ];
        foreach($questions as $value){
            array_push($headingsArray, $value->question);
        }
        return $headingsArray;
    }

    public function map($student): array
    {
        $courseArr = [];
        $batchArr = [];

        $courses = $student->enrollments->map(
            fn($enrollment) => $enrollment->course->course_name
        );
        foreach ($courses as $val) {
            $courseArr[] = $val;
        }
        $Courses = implode(',', $courseArr);

        $batches = $student->enrollments->map(
            fn($enrollment) => $enrollment->batch?->batch_date
        );
        foreach ($batches as $val) {
            $batchArr[] = $val;
        }
        $Batches = implode(',', $batchArr);

        $answerArray = [
            $student->id,
            $student->full_name,
            $student->email,
            $student->phone,
            // $student->address,
            // $student->pin_code,
            // $student->status,
            $Courses,
            $Batches,
            // 'N'
        ];

        $questions = EnrollmentQuestion::orderBy('id')->get();
        $enrollment_form_data = $student->enrollmentQuestionAnswers;
        foreach($questions as $value){
            foreach($enrollment_form_data as $enrollment_value){
                if($value->id == $enrollment_value->question_id){
                    array_push($answerArray, $enrollment_value->answer);
                } else{
                    array_push($answerArray, null);
                }
            }
        }

        return $answerArray;
    }
}
