<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Modules\Course\Http\Controllers\CourseController;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\Evaluator\Http\Controllers\EvaluatorController;
use Modules\Student\Http\Controllers\StudentController;
use Modules\StudentAssignment\Http\Controllers\StudentAssignmentController;

class SyncDashboardApiData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dashboard:sync-dashboard-apis-data-into-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync dashboard apis data to cache';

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
        // Student data api
        if (!Cache::has('dashboard.student.data')) {
            app(StudentController::class)->studentsDashboardData();
        }


        // Evaluator Api data
        if (!Cache::has('dashboard.evaluator_results.data')) {
            app(EvaluatorController::class)->evaluatorsResultsDashboardData();
        }


        // Enrollment Data api
        if (!Cache::has('dashboard.enrollments.data')) {
            app(EnrollmentController::class)->enrollmentsDashboardData();
        }

        // Student Assignments Data api
        if (!Cache::has('dashboard.student_assignments.data')) {
            app(
                StudentAssignmentController::class
            )->studentAssignmentsDashboardData();
        }

        // Course Assignment Data api
        if (!Cache::has('dashboard.course_assignment.data')) {
            app(
                CourseController::class
            )->courseStudentAssignmentsDashboardData();
        }

        return 0;
    }
}
