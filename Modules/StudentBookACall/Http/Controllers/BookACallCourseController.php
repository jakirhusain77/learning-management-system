<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Course\Entities\Course;
use Modules\Student\Entities\Student;

class BookACallCourseController extends Controller
{
    /**
     * Display a listing of the courses for specific instructor.
     * @return Renderable
     */
    public function getCoursesForInstructor($instructorId)
    {
        $courses = Course::whereHas('instructors', function ($query) use ($instructorId) {
            $query->where('instructor_id', $instructorId);
        })->get();

        if (!$courses) {
            return response()->json(['error' => 'Instructor not found'], 404);
        }

        return response()->json([
            'status' => 'success',
            'courses' => $courses,
            'message' => 'Courses fetched successfully'
        ], 200);
    }

    /**
     * Display a listing of the courses for specific student.
     * @return Renderable
     */
    public function getCoursesForStudent($studentId)
    {
        $student = Student::with('courses')->find($studentId);

        if (!$student) {
            return response()->json(['error' => 'Student not found'], 404);
        }

        $courses = $student->courses;

        return response()->json([
            'status' => 'success',
            'courses' => $courses,
            'message' => 'Courses fetched successfully'
        ], 200);
    }
}
