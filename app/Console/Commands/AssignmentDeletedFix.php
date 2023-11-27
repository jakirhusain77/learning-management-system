<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Assignment\Entities\Assignment;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Illuminate\Support\Facades\File;


class AssignmentDeletedFix extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assignment:deleted-fix-from-backup-db';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Multiple Assignments has been deleted in Both AP. So need to add those assignments from Backup DB';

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

        $assignments = Assignment::on('staging')
            //->where('id', '>', 3545)
            ->whereIn('id', [
                7518294,
                8333654,
                7535491,
                7518290,
                7508055,
                7387376
            ])
            ->lazy(250);

        foreach ($assignments as $assignment) {
            echo $assignment->id . "\n";


            \Log::info("");
            File::append(storage_path('logs/laravel.log'), "Assignment ::" . $assignment->id . "-");

            // Check assignment id is present or not if not then add
            $isAssignmentPresent = Assignment::find($assignment->id);
            if (!$isAssignmentPresent) {
                $newAssignment = new Assignment();
                $newAssignment->fill($assignment->getAttributes());
                $newAssignment->save();
            } else {
                //continue;
            }

            // Check how many student assignment is there
            $studentAssignments = StudentAssignment::on('staging')
                ->where(['assignment_id' => $assignment->id])
                ->get();

            File::append(storage_path('logs/laravel.log'), "Student Assignments Count:: " . count($studentAssignments)) . "--";


            if (count($studentAssignments)) {
                foreach ($studentAssignments as $studentAssignment) {

                    // Check already exits or not
                    $isStudentAssignmentPresent = StudentAssignment::find($studentAssignment->id);
                    if (!$isStudentAssignmentPresent) {
                        // add new student assignment
                        $newStudentAssignment = new StudentAssignment();
                        $newStudentAssignment->fill($studentAssignment->getAttributes());
                        $newStudentAssignment->save();

                        //File::append(storage_path('logs/laravel.log'), "Add:" . $studentAssignment->id . ",");
                    }


                    // Add Result
                    $results = Result::on('staging')
                        ->where(['assignment_id' => $studentAssignment->id])
                        ->get();

                    //File::append(storage_path('logs/laravel.log'), "Student Result Count:" . count($results) . " --");
                    foreach ($results as $result) {


                        // Check already exits or not
                        $isResultPresent = Result::find($result->id);
                        if (!$isResultPresent) {
                            // add new student assignment
                            $newResult = new Result();
                            $newResult->fill($result->getAttributes());
                            $newResult->save();

                            //File::append(storage_path('logs/laravel.log'),  $result->id . ",");
                        }


                        //File::append(storage_path('logs/laravel.log'), "Student Score-");
                        //check is there any score added
                        $resultScores = ResultExerciseScore::on('staging')
                            ->where(['result_id' => $result->id])
                            ->get();

                        foreach ($resultScores as $score) {
                            $isScorePresent = Result::find($result->id);

                            if (!$isScorePresent) {
                                // add new student assignment
                                $newResultScore = new ResultExerciseScore();
                                $newResultScore->fill($score->getAttributes());
                                $newResultScore->save();

                                //File::append(storage_path('logs/laravel.log'),  $score->id . ",");
                            }
                        }
                    }
                }
            }
            File::append(storage_path('logs/laravel.log'), '', PHP_EOL);
            echo "\n";
        }

        return 0;
    }
}
