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
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Find the course and its instructors
            $course = Course::findOrFail($courseId);
            $course_instructors = $course->instructors()->with('user')->get();

            if ($course_instructors->isEmpty()) {
                return response()->json(['error' => 'Instructor not found'], 404);
            }

            $instructors = collect();
            $course_instructors->each(function ($instructor) use ($instructors) {
                $instructors->push($instructor->user);
            });

            $instructorList = [];

            foreach ($instructors as $instructor) {
                $user_id = $instructor->id;

                // Build the full API endpoint URL for getting user events
                $apiEndpoint = "{$baseApiUrl}user-events/{$user_id}";

                // Send the GET request to the third-party API to get user events
                $response = Http::get($apiEndpoint);

                // Handle the response
                if ($response->successful()) {
                    $eventCount = count($response->json());

                    if ($eventCount > 0) {
                        $instructorList[] = $instructor;
                    }
                } else {
                    // Log error for unsuccessful response
                    $errorCode = $response->status();
                    $errorBody = $response->body();
                    \Log::error("Error occurred while fetching events for user ID {$user_id}. Response body: " . $errorBody);
                }
            }

            return response()->json([
                'status' => 'success',
                'instructors' => $instructorList,
                'message' => 'Instructors fetched successfully'
            ], 200);
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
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
