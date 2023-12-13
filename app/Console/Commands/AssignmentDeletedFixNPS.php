<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;

class AssignmentDeletedFixNPS extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assignment:deleted-fix-nps-from-backup-db';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Many first assignments have been deleted! So need to revert all the first assignments';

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
        $firstAssignmentLogs = FirstAssignmentSendLog::on('staging')->lazy(250);
        foreach ($firstAssignmentLogs as $firstAssignment) {
            echo $firstAssignment->id . ":-";

            $isexits = FirstAssignmentSendLog::query()
                ->where('enrollment_id', $firstAssignment->enrollment_id)
                ->where('assignment_id', $firstAssignment->assignment_id)
                ->where('course_id', $firstAssignment->course_id)
                ->where('batch_id', $firstAssignment->batch_id)
                ->get();

            if (!$isexits) {
                $newAssignmentLog = new FirstAssignmentSendLog();
                $newAssignmentLog->fill($firstAssignment->getAttributes());
                $newAssignmentLog->save();
                echo "Updated! \n";
            } else {
                echo "Already Exits \n";
            }
        }
        return 0;
    }
}
