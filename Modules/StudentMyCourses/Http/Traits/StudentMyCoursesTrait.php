<?php

namespace Modules\StudentMyCourses\Http\Traits;

use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;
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
        return AllEnrollmentListingResource::collection($this->studentMyCoursesRepo->getAllEnrollments(auth()->user()->id));
    }


    public function exerciseCalculation($enrollment_id)
    {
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

    public function getEnrollmentRelatedToPackage($package_id)
    {
        return AllEnrollmentListingResource::collection($this->studentMyCoursesRepo->getAllPackageEnrollments(auth()->user()->id,$package_id));
    }

    public function getAssignmentsRelatedToEnrollment(Enrollment $enrollment)
    {
        return StudentAssignmentResource::collection($this->studentMyCoursesRepo->getAllAsignments($enrollment->id));
    }
}