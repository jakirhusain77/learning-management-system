<?php

namespace Modules\Student\Exports;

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

    protected $data;
    private StudentRepositoryInterface $studentRepo;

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
        $questions = EnrollmentQuestion::query()
            ->whereHas('answer')
            ->get();
        $headingsArray = [
            'Student Id',
            'Name',
            'Email',
            'Gender',
            'Enrollment Date',
            'Mobile',
            'Country Code',
            'Address',
            'City',
            'State',
            'Country',
            'Cv Link',
            'Linkedin Link',
            'Courses',
            'Batches',
            'enrollment_form_filled'
        ];
        foreach ($questions as $value) {
            $headingsArray[] = $value->question;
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
        $coursess = implode(',', $courseArr);

        $batches = $student->enrollments->map(
            fn($enrollment) => $enrollment->batch?->batch_date
        );
        foreach ($batches as $val) {
            $batchArr[] = $val;
        }
        $batchess = implode(',', $batchArr);

        $enrollment_form_filled = $student->enrollmentQuestionAnswers;

        $answerArray = [
            $student->id,
            $student->full_name,
            $student->email,
            $student->gender,
            $student->created_at->format('d-m-Y'),
            $student->phone,
            $student->countryRelation?->phone_code,
            $student->address,
            $student->city,
            $student->state,
            $student->country,
            $student->cv_title,
            $student->linked_in_link,
            $coursess,
            $batchess,
            count($enrollment_form_filled) > 0 ? 'Y' : 'N'
        ];

        $questions = EnrollmentQuestion::query()
            ->whereHas('answer')
            ->get();
        $enrollment_form_data = $student->enrollmentQuestionAnswers;
        foreach ($questions as $value) {
            $answer = [];
            foreach ($enrollment_form_data as $enrollment_value) {
                if ($value->id === $enrollment_value->question_id) {
                    $answer = implode(',', $enrollment_value->answer);
                }
            }
            $answerArray[] = $answer;
        }

        return $answerArray;
    }
}
