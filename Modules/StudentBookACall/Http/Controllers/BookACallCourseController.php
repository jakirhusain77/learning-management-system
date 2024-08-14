<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Entities\BookACallUserEvent;

class BookACallCourseController extends Controller
{
    /**
     * Display a listing of the courses for specific instructor.
     * @return Renderable
     */
    public function getInstructorsOfCourse($courseId)
    {
        $studentId = Auth::user()->id;

         // // Fetch active enrollments for the student with non-null batch_id
        $enrollments = Enrollment::where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->where('status', Enrollment::ACTIVE)
            ->whereNotNull('batch_id')
            ->first();


        // Check if enrollments exist
            if (!$enrollments) {
                return response()->json([
                    'status' => 'success',
                    'instructors' => [],
                    'message' => 'Batch is not assigned for this course'
                ], 200);
            }else{
            $course = Course::findOrFail($courseId);

            $course_instructors = $course->instructors()
            ->whereHas('user', function ($query) {
                $query->where('status', User::USER_APPROVED); // Check if the user is active
            })
            ->with('user')
            ->get();


            $instructors = collect();
            if (!$course_instructors) {
                return response()->json(['error' => 'Instructor not found'], 404);
            }else {
                $course_instructors->each(function ($instructor) use ($instructors) {
                    $instructors->push($instructor->user);
                });
            }

      $instructorList = [];

    // Loop through each instructor
            foreach ($instructors as $instructor) {
                $user_id = $instructor->id;

                // Check if the specific user has events
                $userHasEvent = User::where('id', $user_id)->where('has_event', User::HAS_EVENT)->exists();

                // If the user has events, add the instructor to the list
                if ($userHasEvent) {
                    $instructorList[] = $instructor;
                }
            }
            return response()->json([
                'status' => 'success',
                'instrucors' => $instructorList,
                'message' => 'Instructors fetched successfully'
            ], 200);
        }
    }



    /**
     * Display a listing of the courses for specific student.
     * @return Renderable
     */
    public function getCoursesForStudent()
    {
        $studentId = Auth::user()->id;
        $student = Student::with('enrollments')->find($studentId);

        $enrollments = $student->enrollments()
        ->where('status', Enrollment::ACTIVE)
        ->get();


        $courses = [];
        foreach($enrollments as $enrollments){
            $courses[] = $enrollments->course_id;
        }

        $courses = array_unique($courses);

        if (!$student) {
            return response()->json(['error' => 'Student not found'], 404);
        }

        $courses = Course::whereIn('id', $courses)->select('id','course_name')->get();

        return response()->json([
            'status' => 'success',
            'courses' => $courses,
            'message' => 'Courses fetched successfully'
        ], 200);
    }
}
