<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\Course\Entities\Course;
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

        $course = Course::findOrFail($courseId);

        $course_instructors = $course->instructors()->with('user')->get();

        $instructors = collect();
        if (!$course_instructors) {
            return response()->json(['error' => 'Instructor not found'], 404);
        }else {
            $course_instructors->each(function ($instructor) use ($instructors) {
                $instructors->push($instructor->user);
            });
        }

        // $instructorList = [];
        foreach($instructors as $instructor)
        {
            $user_id = $instructor->id;

            $userHasEvent = User::where('has_event', User::HAS_EVENT)->first();

            // Initialize the instructor list array
            $instructorList = [];

            // If a user with has_event exists, add the instructor to the list
            if ($userHasEvent) {
                $instructorList[] = $instructor;
            }
            $instructorList[] = $instructor;
        }

        return response()->json([
            'status' => 'success',
            'instrucors' => $instructor,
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

        $enrollments = $student->enrollments->where('status', Course::STATUS_ACTIVE);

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
