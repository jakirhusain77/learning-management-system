<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Notifications\ClassNotificationToStudentsBeforeTwoHours;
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
    protected $description = 'This command will send notification to students which have the class in the next two hours :10th Jan 2023';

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
        $hour = now()
            ->addHours(2)
            ->format('H');

        $now = now()->format('Y-m-d');
        $startTime = $now . ' ' . $hour . ':00:00';
        $endTime = $now . ' ' . $hour . ':59:59';
        $classes = ClassOccurranceDate::query()
            ->where(function (Builder $query) use ($startTime, $endTime) {
                $query
                    ->whereRelation('classes', 'status', '=', Classes::ONN)
                    ->whereBetween('class_start', [$startTime, $endTime]);
            })
            ->with([
                'classes',
                'classes.classCourse',
                'classes.classCourse.classCourseBatch',
                'students.enrollments'
            ])
            ->lazy(200);

        foreach ($classes as $class) {
            foreach (
                $class->classes->classCourse->toArray()
                as $key => $course
            ) {
                foreach ($course['class_course_batch'] as $batch) {
                    $enrollments = Enrollment::with([
                        'student' => function ($q) {
                            $q->where('status', Student::ACTIVE);
                        }
                    ])
                        ->where('course_id', $course['course_id'])
                        ->where('batch_id', $batch['batch_id'])
                        ->where('status', Enrollment::ACTIVE)
                        ->get();
                    foreach ($enrollments as $enrollment) {
                        if (
                            $enrollment?->student?->status === Student::ACTIVE
                        ) {
                            $enrollment->student->notify(
                                new ClassNotificationToStudentsBeforeTwoHours(
                                    $class,
                                    $enrollment->student
                                )
                            );
                        }
                    }
                }
            }
            // for package
            foreach (
                $class->classes->classPackage->toArray()
                as $key => $package
            ) {
                $enrollments = Enrollment::with([
                    'student' => function ($q) {
                        $q->where('status', Student::ACTIVE);
                    }
                ])
                    ->where('package_id', $package['package_id'])
                    ->where('status', Enrollment::ACTIVE)
                    ->groupBy('student_id')
                    ->get();
                foreach ($enrollments as $enrollment) {
                    if ($enrollment?->student?->status === Student::ACTIVE) {
                        $enrollment->student->notify(
                            new ClassNotificationToStudentsBeforeTwoHours(
                                $class,
                                $enrollment->student
                            )
                        );
                    }
                }
            }
        }
        return 0;
    }
}
