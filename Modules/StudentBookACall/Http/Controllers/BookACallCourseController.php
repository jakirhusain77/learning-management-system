<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseInstructorMapping;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Package\Entities\PackageCourseMapping;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Entities\BookACallUserEvent;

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
            if (is_null($courseInEnrollment->batch_id)) {
                return response()->json([
                    'status' => 'success',
                    'instructors' => [],
                    'message' => 'Batch is not assigned for this course'
                ], 200);
            }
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
    public function getCoursesForStudent()
    {
        $studentId = Auth::user()->id;
        $student = Student::with('enrollments')->find($studentId);

        if (!$student) {
            return response()->json([
                'error' => 'error',
                'data' => [],
                'message' => 'Student not found',
                ]
                , 404);
        }

        $enrollments = $student->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->get();

        $courses = [];
        $packages = [];

        foreach ($enrollments as $enrollment) {
            // Add course IDs if type is NORMAL_ENROLLMENT or BOOTCAMP_ENROLLMENT
            if ($enrollment->type == Enrollment::NORMAL_ENROLLMENT ||
                $enrollment->type == Enrollment::BOOTCAMP_ENROLLMENT) {
                $courses[] = $enrollment->course_id;
            }

            // Add package IDs if type is PACKAGE_ENROLLMENT or PACKAGE_BATCH_ENROLLMENT
            if ($enrollment->type == Enrollment::PACKAGE_ENROLLMENT ||
                $enrollment->type == Enrollment::PACKAGE_BATCH_ENROLLMENT) {
                $packages[] = $enrollment->package_id;
            }
        }

            // Remove duplicate course and package IDs
            $courses = array_unique($courses);
            $packages = array_unique($packages);

        // Fetch unique courses
        $responseCourses = Course::whereIn('id', $courses)
            ->select('id', 'course_name')
            ->get()
            ->map(function ($course) {
                return array_merge($course->toArray(), ['type' => 'course']);
            })
            ->toArray();


        // Fetch unique packages and append them as courses
      $responsePackages = Package::whereIn('id', $packages)
        ->select('id', 'name as course_name')
        ->get()
        ->map(function ($package) {
            return array_merge($package->toArray(), ['type' => 'package']);
        })
        ->toArray();


        // Merge courses and packages arrays
        $responseCourses = array_merge($responseCourses, $responsePackages);

        return response()->json([
            'status' => 'success',
            'courses' => $responseCourses,
            'message' => 'Courses and packages fetched successfully'
        ], 200);
    }



}
