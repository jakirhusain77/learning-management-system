<?php

namespace Modules\CourseCompletionMaster\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel;
use Modules\CourseCompletionMaster\Exports\CourseCompletionMasterExport;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;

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
        if($bootcamp_id){
            return $this->courseCompletionMasterRepo->getBootcampWrittenCount($bootcamp_id,$student_id);        
        }
        if($enrollment_id){
            return $this->courseCompletionMasterRepo->getEnrollmentWrittenCount($enrollment_id,$student_id);
        }
    }

    public function getSubjectiDoneByStudent(
        $student_id,
        $enrollment_id = null
    ) {
        if($enrollment_id){
            return $this->courseCompletionMasterRepo->getEnrollmentSubjectiveCount($enrollment_id,$student_id);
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
}
