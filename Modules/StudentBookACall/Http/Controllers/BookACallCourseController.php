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
        // $studentId = Auth::user()->id;
        // \Log::info($studentId);

        // // Fetch active enrollments for the student with non-null batch_id
        // $enrollments = Enrollment::where('student_id', $studentId)
        //     ->where('status', Enrollment::ACTIVE)
        //     ->whereNotNull('batch_id')
        //     ->get();

        // Check if enrollments exist
        // if ($enrollments->isEmpty()) {
        //     return response()->json([
        //         'status' => 'success',
        //         'instructors' => [],
        //         'message' => 'Batch is not assigned for this course'
        //     ], 200);
        // }

        // Find the course
        $course = Course::findOrFail($courseId);

        // Fetch instructors of the course with their user details
        $courseInstructors = $course->instructors()->with('user')->get();

        // Collect instructors
        $instructors = collect();

        if ($courseInstructors->isEmpty()) {
            return response()->json(['error' => 'Instructors not found'], 404);
        } else {
            $courseInstructors->each(function ($instructor) use ($instructors) {
                $instructors->push($instructor->user);
            });
        }

        // Filter instructors who have events
        $instructorList = [];

        foreach ($instructors as $instructor) {
            $userId = $instructor->id;

            // Check if the specific user has events
            $userHasEvent = User::where('id', $userId)
                ->where('has_event', User::HAS_EVENT)
                ->exists();

            // If the user has events, add the instructor to the list
            if ($userHasEvent) {
                $instructorList[] = $instructor;
            }
        }

        return response()->json([
            'status' => 'success',
            'instructors' => $instructorList,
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
