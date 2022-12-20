<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Notifications\ClassNotificationToStudentsAtNight;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;

class ClassNotificationToStudentsTwoHoursBeforeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'class:send-two-hours-before-notification-to-students';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send notification to students which have the class in the next two hours';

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
    public function handle(): int
    {
        $hour = now()->addHours(2)->format('H');

        $now = now()->format("Y-m-d");
        $startTime = $now . ' ' . $hour . ':00:00';
        $endTime = $now . ' ' . $hour . ':59:59';
        $classes = ClassOccurranceDate::query()
            ->where(function (Builder $query) use ($startTime, $endTime) {
                $query->whereRelation('classes', 'status', '=', Classes::ONN)
                    ->whereRelation('students', 'status', '=', Student::ACTIVE)
                    ->whereBetween('class_start', [$startTime, $endTime]);
            })->with(['classes', 'classes.classCourse', 'classes.classCourse.classCourseBatch', 'students.enrollments'])->lazy(200);

        foreach ($classes as $class) {
            foreach ($class->students as $student) {
                $enrollment = $student->enrollments->where('status', Enrollment::ACTIVE)
                    ->whereIn('course_id', $class->classes->classCourse->pluck('course_id')->toArray())
                    ->whereIn('batch_id', $class->classes->classCourse->first()->classCourseBatch->pluck(['batch_id'])->toArray())->first();

                if ($enrollment) {
                    $student->notify(new ClassNotificationToStudentsAtNight($class, $student));
                }
            }
        }
        return 0;
    }
}
