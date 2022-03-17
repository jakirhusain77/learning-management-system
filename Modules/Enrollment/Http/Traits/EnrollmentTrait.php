<?php

namespace Modules\Enrollment\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Excel;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Exports\EnrollmentExport;
use Modules\Enrollment\Http\Controllers\EnrollmentController;

trait EnrollmentTrait
{
    /**
     * @param $request
     * @param $student
     * @return Model
     */
    public function createCourseEnrollment($request, $student): Model
    {
        return $this->enrollmentRepo->create([
            'course_id' => $request['course_id'],
            'reference_package' => $request['reference_package'] ?? null,
            'bootcamp_name' => $request['bootcamp_name'] ?? null,
            'student_id' => $student->id,
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $request['created_by']
        ]);
    }

    /**
     * @param $request
     * @param $courseId
     */
    public function createPackageEnrollment($request, $courseId)
    {
        $enrollment = $this->enrollmentRepo->create([
            'course_id' => $courseId,
            'student_id' => $request['student_id'],
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $request['created_by']
        ]);

        $this->enrollmentRepo->update($enrollment->id, [
            'enrollment_code' => $this->generateEnrollmentCodeForPackage(
                $enrollment->id
            )
        ]);
    }

    public function export()
    {
        return $this->excel->download(
            new EnrollmentExport($this->enrollmentRepo),
            'enrollments.csv',
            Excel::CSV
        );
    }

    /**
     * @param int $enrollmentId
     * @param int $courseId
     * @param int $batchId
     * @return string
     */
    protected function generateEnrollmentCodeForCourse(
        int $enrollmentId,
        int $courseId,
        int $batchId
    ): string {
        return 'LS/' . $courseId . '/' . $batchId . '/' . $enrollmentId;
    }

    /**
     * @param int $enrollmentId
     * @return string
     */
    protected function generateEnrollmentCodeForPackage(
        int $enrollmentId
    ): string {
        return 'LS/BWAP/' . $enrollmentId;
    }
}
