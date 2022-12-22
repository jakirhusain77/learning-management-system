<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

class AllEnrollmentListingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'updated_by',
                    'student_id',
                    'course_id',
                    'batch_id',
                    'package_id',
                    'created_by',
                    'reference_package',
                    'certificate_file',
                    'certified_datetime',
                    'certified_by',
                    'is_certified'
                ])
            ),


            'batch_id' => $this->get_batch_id($this->batch),
            'batch_name' => $this->get_batch_name($this->batch),
            'certificatFile' => $this->certificate_file,
            'certified' => $this->is_certified ? 'Y' : 'N',
            'complete' => ($this->completed == 0) ? 'N' : 'Y',
            'course_id' => $this->get_course_id($this->course),
            'course_img' => $this->get_course_image_path($this->course),
            'course_name' => $this->get_course_name($this->course),
            'course_name_id' => $this->get_course_id($this->course),
            'marksheet' => null,
            'marksheetFile' => null,
            'mcqVaild' => $this->getMcqValid($this->passing_criteria),
            'passCriteria' => $this->passing_criteria,
            'pkg_name' => $this->get_package_name($this->package),
            'reqForCertificate' => ($this->request_for_certificate == 0) ? 'N' : 'Y',
            'student_email' => $this->student->email,
            'student_id' => $this->student->id,
            'packageId' => $this->get_package_id($this->package),
            'given_assignment' => $this->getTotalAssignment($this->id, 'given_assignment'),
            'submit_assignment' => $this->getTotalAssignment($this->id, 'submit_assignment'),
            'submit_percentage' => $this->getTotalAssignment($this->id, 'submit_percentage'),
            'total_submitted_weekly_assignment' => $this->getTotalAssignment($this->id, 'total_submitted_weekly_assignment'),
            'total_submitted_writing_assignment' => $this->getTotalAssignment($this->id, 'total_submitted_writing_assignment'),
            'total_weekly_assignment' => $this->getTotalAssignment($this->id, 'total_weekly_assignment'),
            'total_writing_assignment' => $this->getTotalAssignment($this->id, 'total_writing_assignment'),
            'course_batch' => $this->courseDetails($this->course, $this->batch)

        ];
    }

    private function getMcqValid($passing_criteria = null)
    {
        if ($passing_criteria) {
            $criteria = json_decode($passing_criteria, true);
            if (isset($criteria[0]['lms_mcq']) && $criteria[0]['lms_mcq'] == 'Y') {
                $data = 'Y';
            } else {
                $data = 'N';
            }
        } else {
            $data = 'N';
        }
        return $data;
    }

    private function courseDetails($course, $batch)
    {
        if ($batch) {
            return $course->course_name . "(" . $batch->batch_date . ")";
        }
        return $course->course_name;
    }


    private function get_course_name($course)
    {
        return $course->course_name;
    }

    private function get_course_image_path($course)
    {
        return $course->image_path ? $course->image_path : "http://lsap.lawsikho.in/assets/images/course-image.jpg";
    }

    private function get_course_id($course)
    {
        return $course->id;
    }

    private function get_package_name($package)
    {
        if ($package) {
            return $package->name;
        }
        return null;
    }

    private function get_package_id($package)
    {
        if ($package) {
            return $package->id;
        }
        return null;
    }

    private function get_batch_name($batch)
    {
        if ($batch) {
            return $batch->batch_date;
        }
        return null;
    }

    private function get_batch_id($batch)
    {
        if ($batch) {
            return $batch->id;
        }
        return null;
    }

    private function getTotalAssignment($id, $var)
    {
        $data = app(StudentMyCoursesController::class)->exerciseCalculation($id);

        if ($var == 'given_assignment') {
            return $data['given_assignment'];
        }

        if ($var == 'submit_assignment') {
            return $data['submit_assignment'];
        }

        if ($var == 'submit_percentage') {
            return $data['submit_percentage'];
        }

        if ($var == 'total_submitted_weekly_assignment') {
            return $data['total_submitted_weekly_assignment'];
        }

        if ($var == 'total_submitted_writing_assignment') {
            return $data['total_submitted_writing_assignment'];
        }

        if ($var == 'total_weekly_assignment') {
            return $data['total_weekly_assignment'];
        }

        if ($var == 'total_writing_assignment') {
            return $data['total_writing_assignment'];
        }


    }
}
