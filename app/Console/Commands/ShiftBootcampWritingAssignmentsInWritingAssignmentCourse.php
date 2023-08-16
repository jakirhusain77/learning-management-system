<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;

class ShiftBootcampWritingAssignmentsInWritingAssignmentCourse extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:ShiftBootcampWritingAssignmentsInWritingAssignmentCourse';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Shift all Writing Assignment In Writing Assignment Course in Bootcamp';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->syncWritingAssignments();
        return 0;
    }

    function syncWritingAssignments(): void
    {
        //$id = 5675;
        // Get Students
        //$students = Student::where('status', Student::ACTIVE)->where('id', $id)->get();
        Student::where('status', Student::ACTIVE)->orderBy('id', 'ASC')
            ->chunk(500, function ($students) {
                foreach ($students as $student) {
                    // Get Unique Bootcamps
                    $bootcamps = Enrollment::where('student_id', $student->id)->whereNotNull('bootcamp_id')->groupBy('bootcamp_id')->get();
                    foreach ($bootcamps as $bootcamp) {
                        // Get Only Writing Course Bootcamp
                        $writingCourseEnrollment = Enrollment::where([
                            'student_id' => $student->id,
                            'bootcamp_id' => $bootcamp->bootcamp_id
                        ])->whereIn('course_id', [135])->first();


                        // Get All Non Writing Course Bootcamp
                        $enrollments = Enrollment::where([
                            'student_id' => $student->id,
                            'bootcamp_id' => $bootcamp->bootcamp_id
                        ])->whereNotIn('course_id', [135])->get();

                        //Get Assignments
                        foreach ($enrollments as $enrollment) {
                            $studentAssignments = StudentAssignment::where([
                                'enrollment_id' => $enrollment->id,
                            ])->whereHas('assignment', function ($q) {
                                $q->where('assignment_type', 1);
                            })->pluck('id');


                            // Update Student Assignment
                            if ($writingCourseEnrollment) {
                                StudentAssignment::whereIn('id', $studentAssignments)->update([
                                    'enrollment_id' => $writingCourseEnrollment->id
                                ]);
                            }
                        }

                        echo "Student: " . $student->id . " , bootcamp Id:" . $bootcamp->bootcamp_id . "\n";
                    }
                }
            });
    }
}
