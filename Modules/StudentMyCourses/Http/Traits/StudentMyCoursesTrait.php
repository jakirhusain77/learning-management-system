<?php

namespace Modules\StudentMyCourses\Http\Traits;

use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentMyCourses\Http\Resources\AllEnrollmentListingResource;
use Modules\StudentMyCourses\Repositories\Interfaces\StudentMyCoursesRepositoryInterface;

trait StudentMyCoursesTrait
{
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private StudentMyCoursesRepositoryInterface $studentMyCoursesRepo;

    public function __construct(
        EnrollmentRepositoryInterface $enrollmentRepo,
        StudentMyCoursesRepositoryInterface $studentMyCoursesRepo
    ) {
        $this->enrollmentRepo = $enrollmentRepo;
        $this->studentMyCoursesRepo = $studentMyCoursesRepo;
    }

    public function getAllEnrollments()
    {
        return AllEnrollmentListingResource::collection( $this->studentMyCoursesRepo->getAllEnrollments(auth()->user()->id));
    }


    public function exerciseCalculation($enrollment_id)
    {
        // $enrollment = $this->enrollmentRepo->findById($enrollment_id);

        // $data[0] = $this->studentMyCoursesRepo->getTotalWrittenExercise($enrollment_id);
        // $data[2] = $this->studentMyCoursesRepo->getTotalSubjectiveExercise($enrollment_id);
        // $data[3] = $this->studentMyCoursesRepo->getSubmittedWrittenExercise($enrollment_id);
        // $data[4] = $this->studentMyCoursesRepo->getSubmittedSubjectiveExercise($enrollment_id);


        $data['total_writing_assignment'] = $this->studentMyCoursesRepo->getTotalWrittenExercise($enrollment_id);
        $data['total_submitted_writing_assignment'] = $this->studentMyCoursesRepo->getSubmittedWrittenExercise($enrollment_id);;

        $data['total_weekly_assignment'] = $this->studentMyCoursesRepo->getTotalSubjectiveExercise($enrollment_id);;
        $data['total_submitted_weekly_assignment'] =$this->studentMyCoursesRepo->getSubmittedSubjectiveExercise($enrollment_id);
        /*********************************************************/

        $noOfAssignment = $data['total_writing_assignment'] + $data['total_weekly_assignment'];
        $noOfAssignmentSubmit = $data['total_submitted_weekly_assignment'] + $data['total_submitted_writing_assignment'];
        $data['given_assignment'] = $noOfAssignment;
        $data['submit_assignment'] = $noOfAssignmentSubmit;
        $calPer = 0;
        if (($noOfAssignment > 0) && ($noOfAssignmentSubmit > 0)) {
            $calPer = ($noOfAssignmentSubmit / $noOfAssignment) * 100;
        }
        $data['submit_percentage'] = number_format($calPer, 2);

        return $data;

    }
}