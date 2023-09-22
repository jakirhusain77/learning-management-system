<?php

namespace App\Console\Commands;

use App\Models\DeactivatingComment;
use DB;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;

class BootcampCourseMigrationCommand extends Command
{
    use EnrollmentTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string,
     */
    protected $signature = 'BootcampEnrollment:Migration';

    /**
     * The console command description.
     *
     * @var string,
     */
    protected $description = 'This is bootcamp Course Migration. Means In same bootcamp multiple course will be deactivated and multiple will be added';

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
        // Old Course batch Need to Deactive
        $oldCourseId = 204;
        $oldCourseBatchId = 14;

        // New Batch need to add
        $newCourseId = 229;

        // Get All Conditional Students
        $studentEmails = [
            'vishalmskg@gmail.com',
            'nb.nitish000@gmail.com',
            'Krishnabhargav39@gmail.com',
            'shaynadaspattanayak@gmail.com',
            'saivikasbh@gmail.com',
            'advprincyvp@gmail.com',
            'adiclat19@gmail.com',
            'mehranrias47@gmail.com',
            'muhammadazammh@gmail.com',
            'dakshitasingh01@gmail.com'
        ];

        $students = Student::whereIn('email', $studentEmails)->get();
        // Now Foreach student it will be execute
        foreach ($students as $student) {
            echo $student->email . " :: ";

            // This means This student does not have this course now its time for Enrollment
            $enrollment = DB::transaction(function () use (
                $student,
                $oldCourseId,
                $oldCourseBatchId,
                $newCourseId,
            ) {
                // check if same course, batch exist for same student
                $oldEnrollments = Enrollment::query()
                    ->where('course_id', $oldCourseId)
                    ->where('student_id', $student->id)
                    //->where('batch_id', $oldCourseBatchId)
                    ->first();
                $bootcampId = $oldEnrollments->bootcamp_id;
                $bootcamp = Bootcamp::find($bootcampId);

                $request = new Request([
                    'course_id' => $newCourseId,
                    'bootcamp_id' => $bootcampId,
                    'bootcamp_name' => $bootcamp->name,
                    'status' => 1,
                    'created_by' => 185
                ]);

                $checkEnrollmentAlreadyExits = Enrollment::query()
                    ->where('course_id', $newCourseId)
                    ->where('student_id', $student->id)
                    ->where('bootcamp_id', $bootcampId)
                    ->first();
                if (!$checkEnrollmentAlreadyExits) {
                    $newEnrollment = $this->createCourseEnrollment(
                        $request,
                        $student
                    );
                } else {
                    $newEnrollment = null;
                }

                if ($newEnrollment) {
                    echo "\t New Enrollent Added :: " . $newEnrollment->id . " \t";

                    // Attach the batch migrated tag
                    $tag = Tag::query()->firstOrCreate([
                        'name' => 'Course Migrated',
                        'type' => Tag::ENROLLMENT_TAG,
                        'status' => Tag::ACTIVE,
                        'created_by' => 185
                    ]);
                    $newEnrollment->tags()->attach($tag->id, []);

                    // Comment on the previous enrollment
                    $oldEnrollments->comments()->save(
                        DeactivatingComment::query()->create([
                            'comment' =>
                            'Migrated to ' .
                                $newEnrollment->course->course_name .
                                ' course.',
                            'status' => DeactivatingComment::DEACTIVE,
                            'created_by' => 185
                        ])
                    );

                    //Deactivate the previous enrollment
                    $oldEnrollments->update(['status' => Enrollment::PENDING]);
                } else {
                    echo "\t Already have enrollments \t";
                }



                if ($oldEnrollments) {
                    echo " Old Enrollment has been deactivated ";
                } else {
                    echo " Old Enrollment already deactivated ";
                }
            });

            echo "\n";
        }
        return 0;
    }
}
