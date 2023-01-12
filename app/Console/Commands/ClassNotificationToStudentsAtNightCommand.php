<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Notifications\ClassNotificationToStudentsAtNight;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;

class ClassNotificationToStudentsAtNightCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'class:send-night-notification-to-students';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send notification to students at night about their tomorrow classes :10th Jan 2023';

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
        $classes = ClassOccurranceDate::query()
            ->where(function (Builder $query) {
                $query
                    ->whereRelation('classes', 'status', '=', Classes::ONN)
                    ->whereDate('class_start', '=', today());
            })
            ->with([
                'classes',
                'classes.classCourse',
                'classes.classCourse.classCourseBatch'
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
                                new ClassNotificationToStudentsAtNight(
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
                            new ClassNotificationToStudentsAtNight(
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
