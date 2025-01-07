<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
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

        // Fetch active enrollments for the student and course
        $enrollments = Enrollment::where('student_id', $studentId)
            ->where('status', Enrollment::ACTIVE)
            ->where('course_id', $courseOrPackageId)
            ->get();

        // Check for course enrollment directly
        $courseInEnrollment = $this->checkCourseInEnrollment($enrollments, $courseOrPackageId);

        // If course is directly enrolled, return instructors
        if ($courseInEnrollment) {
            return $this->getInstructors([$courseOrPackageId]);
        }

        // Check if course is part of a package, and return instructors
        $courseInPackage = $this->checkCourseInPackage($enrollments, $courseOrPackageId);
        if ($courseInPackage) {
            return $this->getInstructors([$courseOrPackageId]);
        }

        // Return empty response if no relevant enrollments found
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

    private function checkCourseInEnrollment($enrollments, $courseOrPackageId)
    {
        foreach ($enrollments as $enrollment) {
            if ($enrollment->course_id == $courseOrPackageId && is_null($enrollment->package_id)) {
                return true;  // Course found in standalone enrollment
            }
        }

        return false;  // Course not found in standalone enrollment
    }

    // Method to check if course is in a package
    private function checkCourseInPackage($enrollments, $courseOrPackageId)
    {
        foreach ($enrollments as $enrollment) {
            if ($enrollment->package_id !== null && $enrollment->course_id == $courseOrPackageId) {
                return true;  // Course found in package
            }
        }

        return false;  // Course not found in any package
    }


    /**
     * This Function Will Return that student has package or course
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function getCoursesForStudent(Request $request)
    {
        $studentId = Auth::user()->id;
        $student = Student::with('enrollments')->find($studentId);

        if (!$student) {
            return response()->json(
                [
                    'status' => 'error',
                    'data' => [],
                    'message' => 'Student not found',
                ],
                404
            );
        }

        // Extract the query parameters
        $type = $request->query('type');
        $packageId = $request->query('package_id');

        // Initialize the courses array
        $courses = [];

        // Validate the 'type' parameter
        if (!$type || !in_array($type, ['course', 'Package'])) {
            return response()->json([
                'error' => 'Invalid type. Allowed values are "course" or "Package".',
            ], 400);
        }

        // Fetch active enrollments for the student
        $enrollmentsQuery = $student->enrollments()->where('status', Enrollment::ACTIVE);

        // Check if 'course' type is provided
        if ($type == 'course') {
            // Fetch unique course IDs for 'course' or 'bootcamp' enrollments
            $courseIds = $enrollmentsQuery
                ->whereIn('type', [Enrollment::NORMAL_ENROLLMENT, Enrollment::BOOTCAMP_ENROLLMENT])
                ->pluck('course_id')
                ->unique()
                ->toArray();

            if (empty($courseIds)) {
                return response()->json([
                    'error' => 'No active courses/bootcamps found for the student.',
                    'data' => [],
                ], 404);
            }

            // Fetch the courses using the course IDs
            $courses = Course::whereIn('id', $courseIds)
                ->select('id', 'course_name')
                ->get()
                ->map(function ($course) {
                    return array_merge($course->toArray(), ['type' => 'course']);
                })
                ->toArray();
        }

        // Check if 'package' type is provided
        elseif ($type == 'Package') {
            if (!$packageId) {
                return response()->json([
                    'error' => 'Package ID is required for type "package".',
                    'data' => [],
                ], 400);
            }

            // Filter enrollments by package_id and 'package' or 'package_batch' types
            $enrollmentsWithPackage = $enrollmentsQuery
                ->whereIn('type', [Enrollment::PACKAGE_ENROLLMENT, Enrollment::PACKAGE_BATCH_ENROLLMENT])
                ->where('package_id', $packageId)
                ->get();

            if ($enrollmentsWithPackage->isEmpty()) {
                return response()->json([
                    'error' => 'No enrollments found for the specified package.',
                    'data' => [],
                ], 404);
            }

            // Fetch unique course IDs for the provided package
            $courseIds = $enrollmentsWithPackage->pluck('course_id')->unique()->toArray();

            // Fetch the courses using the course IDs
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

        // Initialize result array
        $result = [];

        // Check if the student has any course or bootcamp enrollments (type 1 or 3)
        $courseEnrollments = $student->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->whereIn('type', [Enrollment::NORMAL_ENROLLMENT, Enrollment::BOOTCAMP_ENROLLMENT])
            ->exists();

        // If course or bootcamp exists, add to result
        if ($courseEnrollments) {
            $result[] = [
                'type' => 'course',
                'name' => 'Course/Bootcamp'
            ];
        }

        // Fetch unique package IDs for PACKAGE_ENROLLMENT or PACKAGE_BATCH_ENROLLMENT types
        $packageIds = $student->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->whereIn('type', [Enrollment::PACKAGE_BATCH_ENROLLMENT, Enrollment::PACKAGE_ENROLLMENT])
            ->pluck('package_id')
            ->unique();

        // If no package IDs are found, return an empty response
        if ($packageIds->isNotEmpty()) {
            // Fetch package details for the unique package_ids
            $packages = Package::whereIn('id', $packageIds)
                ->select('id', 'name') // Select necessary columns
                ->get();

            // Map the packages to the result
            $result = array_merge($result, $packages->map(function ($package) {
                return [
                    'type' => 'Package',
                    'package_id' => $package->id,
                    'name' => $package->name
                ];
            })->toArray());
        }

        return response()->json([
            'status' => 'success',
            'data' => $result,
            'message' => 'Courses and Packages Fetched successfully',
        ], 200);
    }
}
