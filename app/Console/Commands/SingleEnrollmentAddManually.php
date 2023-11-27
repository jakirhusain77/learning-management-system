<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;

class SingleEnrollmentAddManually extends Command
{
    use EnrollmentTrait;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enrollment:manually';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add Enrollment to a/multiple student Manually without batch.. Other team mistake';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private StudentController $studentController,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->standaloneEnrollmentAdd();
        return 0;
    }


    function bootcampEnrollmentAdd(): int
    {
        die("bootcamp");
        $courseId = 203;
        $bootcampId = 40;

        // Get All Conditional Students
        $students = Student::with('enrollments')
            ->whereHas('enrollments', function (Builder $query) use ($bootcampId) {
                $query->where('bootcamp_id', $bootcampId);
            })->get();



        // Now Foreach student it will be execute
        foreach ($students as $student) {
            echo $student->email . " :: ";
            // check if same course, batch exist for same student
            $check = Enrollment::query()
                ->where('course_id', $courseId)
                ->where('student_id', $student->id)
                ->where('bootcamp_id', $bootcampId)
                ->first();

            if ($check) {
                echo "This Student Is Already Enrolled with same batch for this course, Please try with another \n";
                continue;
            }

            // This means This student does not have this course now its time for Enrollment
            $enrollment = DB::transaction(function () use (
                $student,
                $courseId,
                $bootcampId
            ) {
                $bootcamp = Bootcamp::find($bootcampId);
                $request = new Request([
                    'course_id' => $courseId,
                    'bootcamp_id' => $bootcampId,
                    'bootcamp_name' => $bootcamp->name,
                    'status' => 1,
                    'created_by' => 185
                ]);

                $courseEnrollment = $this->createCourseEnrollment(
                    $request,
                    $student
                );
                return $courseEnrollment;
            });
            echo "Enrollment Id:" . $enrollment->id . "\n";
        }

        return 0;
    }


    function standaloneEnrollmentAdd(): int
    {
        $courseId = 242;

        // Get All Conditional Students
        $students = Student::whereIn('email', [
            'parasmrsp@gmail.com'
        ])->get();

        // Now Foreach student it will be execute
        foreach ($students as $student) {
            echo $student->email . " :: ";
            // check if same course, batch exist for same student
            $check = Enrollment::query()
                ->where('course_id', $courseId)
                ->where('student_id', $student->id)
                ->first();

            if ($check) {
                echo "This Student Is Already Enrolled with same batch for this course, Please try with another \n";
                continue;
            }

            // This means This student does not have this course now its time for Enrollment
            $enrollment = DB::transaction(function () use (
                $student,
                $courseId
            ) {
                $request = new Request([
                    'course_id' => $courseId,
                    'status' => 1,
                    'created_by' => 185
                ]);

                $courseEnrollment = $this->createCourseEnrollment(
                    $request,
                    $student
                );
                return $courseEnrollment;
            });
            echo "Enrollment Id:" . $enrollment->id . "\n";
        }

        return 0;
    }
}
