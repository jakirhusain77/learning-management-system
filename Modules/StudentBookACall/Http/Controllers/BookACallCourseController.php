<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseInstructorMapping;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Package\Entities\PackageCourseMapping;
use Modules\Student\Entities\Student;

class BookACallCourseController extends Controller
{
    /**
     * Display a listing of the courses for specific instructor.
     * @return Renderable
     */
    public function getInstructorsOfCourse($courseOrPackageId)
    {
        $studentId = Auth::user()->id;

        // Fetch all active enrollments for the student
        $enrollments = Enrollment::where('student_id', $studentId)
            ->where('status', Enrollment::ACTIVE)
            ->get();

        $courseInPackage = false;
        $courseInEnrollment = null;

        foreach ($enrollments as $enrollment) {

            // Check if the passed ID matches with package_id
            if ($enrollment->package_id == $courseOrPackageId) {
                $courseInPackage = true;
                break;
            }

            // Check if courseId is in the course_id column of the enrollment and package_id is null
            if ($enrollment->course_id == $courseOrPackageId && is_null($enrollment->package_id)) {
                $courseInEnrollment = $enrollment;
                break;
            }
        }

        // First scenario: Course is in course_id with a null package_id but has a null batch_id
        if ($courseInEnrollment) {
            // Check if batch_id is null
            // if (is_null($courseInEnrollment->batch_id)) {
            //     return response()->json([
            //         'status' => 'success',
            //         'instructors' => [],
            //         'message' => 'Batch is not assigned for this course'
            //     ], 200);
            // }
            // Proceed if batch_id is not null
            return $this->getInstructors($courseOrPackageId);
        }

        // Second scenario: Course is in package_id
        if ($courseInPackage) {
            // Fetch courses related to the package
            $courseIds = PackageCourseMapping::where('package_id', $courseOrPackageId)
                ->pluck('course_id')
                ->toArray();

            // Get instructors for these courses
            return $this->getInstructorsForCourses($courseIds);
        }

        // If neither condition is met, return an empty response
        return response()->json([
            'status' => 'success',
            'instructors' => [],
            'message' => 'No enrollment found for this course or package'
        ], 200);
    }

    private function getInstructors($courseId)
    {
        // Fetch instructors for the specific course
        $instructorIds = CourseInstructorMapping::where('course_id', $courseId)
            ->pluck('instructor_id')
            ->toArray();

        // Get the instructor details from the user table
        $instructors = User::whereIn('id', $instructorIds)
            ->where('status', User::USER_APPROVED)
            ->where('has_event', User::HAS_EVENT)
            ->get();

        return response()->json([
            'status' => 'success',
            'instrucors' => $instructors,
            'message' => 'Instructors fetched successfully'
        ], 200);
    }

    private function getInstructorsForCourses(array $courseIds)
    {
        // Fetch instructors for the courses related to the package
        $instructorIds = CourseInstructorMapping::whereIn('course_id', $courseIds)
            ->pluck('instructor_id')
            ->toArray();

        // Get the instructor details from the user table
        $instructors = User::whereIn('id', $instructorIds)
            ->where('status', User::USER_APPROVED)
            ->get();

        return response()->json([
            'status' => 'success',
            'instrucors' => $instructors,
            'message' => 'Instructors fetched successfully'
        ], 200);
    }


    /**
     * Display a listing of the courses for specific student.
     * @return Renderable
     */
    public function getCoursesForStudent($type, $packageId = null)
    {
        \Log::info('Type received: ' . $type);  // Debugging the type value

        $studentId = Auth::id();
        $student = Student::with('enrollments')->find($studentId);

        if (!$student) {
            return response()->json(
                [
                    'error' => 'error',
                    'data' => [],
                    'message' => 'Student not found',
                ],
                404
            );
        }

        // Fetch active enrollments for the student
        $enrollments = $student->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->get();

        $courses = [];

        // Check if type is 'course/bootcamp'
        if ($type === 'course') {
            // For 'course/bootcamp', get course names from `Course` table using `course_id`
            $courseIds = $enrollments
                ->whereIn('type', [Enrollment::NORMAL_ENROLLMENT, Enrollment::BOOTCAMP_ENROLLMENT])
                ->pluck('course_id')
                ->unique()
                ->toArray();

            $courses = Course::whereIn('id', $courseIds)
                ->select('id', 'course_name')
                ->get()
                ->map(function ($course) {
                    return array_merge($course->toArray(), ['type' => 'course']);
                })
                ->toArray();
        } elseif ($type === 'package') {
            // For 'package', check if packageId is provided
            if (!$packageId) {
                return response()->json([
                    'error' => 'Package ID is required for type "package"',
                    'data' => [],
                ], 400);
            }

            // Fetch all enrollments for the student with the specific package_id
            $enrollmentsWithPackage = $enrollments
                ->whereIn('type', [Enrollment::PACKAGE_ENROLLMENT, Enrollment::PACKAGE_BATCH_ENROLLMENT])
                ->where('package_id', $packageId);

            if ($enrollmentsWithPackage->isEmpty()) {
                return response()->json([
                    'error' => 'No enrollments found for the specified package.',
                    'data' => [],
                ], 404);
            }

            // Retrieve all course_ids associated with the provided package_id
            $courseIds = $enrollmentsWithPackage
                ->pluck('course_id')
                ->unique()
                ->toArray();

            // Fetch the course names from the courses table
            $courses = Course::whereIn('id', $courseIds)
                ->select('id', 'course_name')
                ->get()
                ->map(function ($course) {
                    return [
                        'id' => $course->id,
                        'course_name' => $course->course_name,
                        'type' => 'package'
                    ];
                })
                ->toArray();
        } else {
            return response()->json([
                'error' => 'Invalid type. Allowed values are "course" or "package".',
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'courses' => $courses,
            'message' => 'Courses fetched successfully'
        ], 200);
    }





    /**
     * This function will return course or Package Name of Perticular Student
     */

    public function getPackageNameForStudent()
    {
        $studentId = Auth::id();
        $student = Student::find($studentId);

        // Check if the student exists
        if (!$student) {
            return response()->json([
                'error' => 'error',
                'data' => [],
                'message' => 'Student not found',
            ], 404);
        }

        $enrollments = $student->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->get();

        $result = [];

        foreach ($enrollments as $enrollment) {
            if (in_array($enrollment->type, [Enrollment::NORMAL_ENROLLMENT, Enrollment::BOOTCAMP_ENROLLMENT])) {
                // If type is 1 (Course) or 3 (Bootcamp)
                $result[] = [
                    'type' => $enrollment->type == Enrollment::NORMAL_ENROLLMENT ? 'course' : 'course',
                    'name' => 'Course/Bootcamp' // Static value as per your requirement
                ];
            } elseif (in_array($enrollment->type, [Enrollment::PACKAGE_BATCH_ENROLLMENT, Enrollment::PACKAGE_ENROLLMENT])) {
                // If type is 2 (Package Batch) or 4 (Package)
                $packageId = $enrollment->package_id; // Assuming 'package_id' is the column in the enrollments table

                // Fetch the package name from the Package table
                $package = Package::find($packageId);

                if ($package) {
                    $result[] = [
                        'type' => 'Package',
                        'package_id' => $package->id,
                        'name' => $package->name
                    ];
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => $result,
            'message' => 'Enrollments Course And Packages Fetched successfully',
        ], 200);
    }
}
