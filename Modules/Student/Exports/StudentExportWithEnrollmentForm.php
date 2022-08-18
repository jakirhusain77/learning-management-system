<?php

namespace Modules\Student\Exports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Enrollment\Entities\EnrollmentQuestion;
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

    public function __construct(StudentRepositoryInterface $studentRepo)
    {
        $this->studentRepo = $studentRepo;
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
        $questions = EnrollmentQuestion::all();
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

        $enrollment_form_filled = $student->enrollmentQuestionAnswers;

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
            count($enrollment_form_filled) > 0 ? 'Y' : 'N'
        ];

        $questions = EnrollmentQuestion::all();
        $enrollment_form_data = $student->enrollmentQuestionAnswers;
        foreach($questions as $value){
            // array_push($answerArray, $enrollment_form_data[0]->answer);
            $answer = [];
            foreach($enrollment_form_data as $enrollment_value){
                if($value->id === $enrollment_value->question_id){
                    $answer = implode(",", $enrollment_value->answer);
                }
            }
            array_push($answerArray, $answer);
        }

        return $answerArray;
    }
}
