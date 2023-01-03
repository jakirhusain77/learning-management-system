<?php

namespace App\Console\Commands\LiveDbSeeding;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;

class UpdateDefaultEvaluatorForCourses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'courses:update-default-evaluator';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        $this->updateDefaultEvaluatorForCourses();
    }

    public function updateDefaultEvaluatorForCourses()
    {
        $this->alert('Command Started');

        $courses = DB::connection('staging')
            ->table('tbl_course')
            ->cursor();
        
        foreach($courses as $course)
        {
            $check_if_course_exist = Course::where('id', $course->id)->where('course_name', '=', $course->course_name)->first();
            if($check_if_course_exist){
                Course::where('id', $course->id)->update([
                    'default_evaluator_id'          => $course->deafult_evaluator_id,
                    'default_written_evaluator_id'  => $course->deafult_written_evaluator_id
                ]);
            }
        }

        $this->alert('Command Ended');
    }
}
