<?php

namespace App\Console\Commands\LiveDbSeeding;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;

class UpdateCourseCompletionMaster extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enrollment:update-course-completion-master';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update Course Completion Master Score By Student ID';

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
        $this->updateCourseCompletionMaster();
    }

    public function updateCourseCompletionMaster()
    {
        $this->alert('Course Completion Master Score Update Started');

        $enrollments = Enrollment::whereIn('id', [22])->get();

        foreach($enrollments as $enrollment){
            app(CourseCompletionMasterController::class)->marksheetCalculation(
                $enrollment
            );
        }

        $this->alert('Course Completion Master Score Update Ended');
    }
}
