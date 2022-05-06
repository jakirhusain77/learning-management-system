<?php

namespace Modules\CourseCompletionMaster\Http\Traits;

use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel;
use Modules\CourseCompletionMaster\Emails\CourseCompletionEmail;
use Modules\CourseCompletionMaster\Exports\CourseCompletionMasterExport;
use Modules\CourseCompletionMaster\Http\Requests\SendEmailRequest;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;

trait CourseCompletionMasterTrait
{
    private Excel $excel;
    private CourseCompletionMasterRepositoryInterface $courseCompletionMasterRepo;

    public function __construct(
        CourseCompletionMasterRepositoryInterface $courseCompletionMasterRepo,
        Excel $excel
    ) {
        $this->excel = $excel;
        $this->courseCompletionMasterRepo = $courseCompletionMasterRepo;
    }

    public function getWrittenDoneByStudent(
        $student_id,
        $enrollment_id = null,
        $bootcamp_id = null
    ) {
        if ($bootcamp_id) {
            return $this->courseCompletionMasterRepo->getBootcampWrittenCount(
                $bootcamp_id,
                $student_id
            );
        }
        if ($enrollment_id) {
            return $this->courseCompletionMasterRepo->getEnrollmentWrittenCount(
                $enrollment_id,
                $student_id
            );
        }
    }

    public function getSubjectiDoneByStudent($student_id, $enrollment_id = null)
    {
        if ($enrollment_id) {
            return $this->courseCompletionMasterRepo->getEnrollmentSubjectiveCount(
                $enrollment_id,
                $student_id
            );
        }
    }

    public function export()
    {
        return $this->excel->download(
            new CourseCompletionMasterExport($this->courseCompletionMasterRepo),
            'Course Completion.csv',
            Excel::CSV
        );
    }

    public function sendEmail(SendEmailRequest $request, Result $result)
    {
        $bodyData = [
            'name' => $result->student->full_name,
            'course_name' =>
                $result->student_assignment->enrollment->course->course_name,
            'batch_name' => $result->student_assignment->enrollment?->batch
                ?->batch_date,
            'enrollment_code' =>
                $result->student_assignment->enrollment->enrollment_code
        ];
        Mail::to($result->student->email)->queue(
            new CourseCompletionEmail(
                bodyData: $bodyData,
                mailBody: $request->mail_body
            )
        );

        return apiResponse([], 'Email sent to student');
    }


    /**
     * @param Enrollment $enrollment
     * @return mixed
     */
    public function generateCertificate(Enrollment $enrollment): mixed
    {
        return apiResponse([],"Certificate generated Successfully");
    }
}
