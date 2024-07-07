<?php

namespace Modules\StudentBookACall\Http\Controllers;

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

            $instructorList = [];
            foreach($instructors as $instructor)
            {
                $user_id = $instructor->id;

                $eventCount = BookACallUserEvent::where('user_id', $user_id)->count();

                if($eventCount > 0){
                    $instructorList[] = $instructor;
                }
            }

            return response()->json([
                'status' => 'success',
                'instrucors' => $instructorList,
                'message' => 'Instructors fetched successfully'
            ], 200);
    }

in this code

  foreach($instructors as $instructor)
            {
                $user_id = $instructor->id;

                $eventCount = BookACallUserEvent::where('user_id', $user_id)->count();

                if($eventCount > 0){
                    $instructorList[] = $instructor;
                }
            }



    /**
     * Display a listing of the courses for specific student.
     * @return Renderable
     */
   public function getCoursesForStudent()
    {
        $studentId = Auth::user()->id;
        $student = Student::with('courses')->find($studentId);

        if (!$student) {
            return response()->json(['error' => 'Student not found'], 404);
        }

        $uniqueCourses = $student->courses
        ->map(function($course) {
             return $course;
        })
        ->unique('course_id')
        ->values(); // reindex the collection

        $courses = $uniqueCourses;

        return response()->json([
            'status' => 'success',
            'courses' => $courses,
            'message' => 'Courses fetched successfully'
        ], 200);
    }
}
