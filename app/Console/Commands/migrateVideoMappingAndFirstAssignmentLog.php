<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;

class migrateVideoMappingAndFirstAssignmentLog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-first-assignment-logs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will migrate first assignments logs form live database';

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
        // $this->localDBClean();

        DB::disableQueryLog();
        DB::connection('staging')->disableQueryLog();

        // First Assignment Send Log Migrations
        $this->firstAssignmentSendLogMigrations();
        
        return 0;
    }

    public function localDBClean(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        FirstAssignmentSendLog::query()->truncate();
        StudentAssignmentVideoMapping::query()->truncate();
        StudentResultVideoMapping::query()->truncate();
        CourseFeaturedAssignmentMapping::query()->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $this->info('Memory Uses After Trancate: ');
    }

    private function firstAssignmentSendLogMigrations(): void
    {
        $this->alert('First Assignment Send Log Migrations Started ');

        $logs = DB::connection('staging')
            ->table('tbl_first_assignment_send_log')
            ->orderBy('id')
            ->cursor();

        foreach ($logs as $log) {
            try {
                FirstAssignmentSendLog::query()->insert([
                    'id' => $log->id,
                    'enrollment_id' => $log->enrollment_id,
                    'assignment_id' => $log->assignment_id,
                    'course_id' => $log->course_id,
                    'batch_id' => $log->batch_id,
                    'first_assignment_send_at' =>
                        $log->first_assignment_send_at,
                    'status' =>
                        $log->status === 'A'
                            ? FirstAssignmentSendLog::status_1
                            : FirstAssignmentSendLog::status_2,
                    'created_at' => $log->created_at,
                    'updated_at' => $log->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('First Assignment Send Log Migrations ended ');
    }
}
