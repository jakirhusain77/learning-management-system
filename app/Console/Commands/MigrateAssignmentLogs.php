<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\Student\Entities\Student;

class MigrateAssignmentLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-assignment-logs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will migrate assignments logs form live database';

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
        //    $this->localDBClean();
        $this->assignmentLogsMigration();
        $this->assignmentLogsWithStudentIdContainsSpaceMigration();

        return 0;
    }

    public function displayMemoryUses($title): void
    {
        $size = memory_get_usage(true);
        $unit = ['b', 'kb', 'mb', 'gb', 'tb', 'pb'];
        $result =
            @round($size / 1024 ** ($i = floor(log($size, 1024))), 2).
            ' '.
            $unit[$i];
        $this->info('Memory Uses: '.$title.' : '.$result);
        unset($size, $unit, $result, $i, $title);
    }

    public function localDBClean(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        AssignmentLog::query()->truncate();
        AssignmentLogMapping::query()->truncate();
        $this->displayMemoryUses('after Truncate');
    }

    private function assignmentLogsMigration(): void
    {
        $this->alert('Assignment logs migration Started ');

        $this->displayMemoryUses('Starting Migration');
        //        $lastAssignmentLogId = 0;
        //        $lastAssignmentLog = AssignmentLog::query()
        //            ->orderBy('id', 'desc')
        //            ->first();
        //        if (!is_null($lastAssignmentLog)) {
        //            $lastAssignmentLogId = $lastAssignmentLog->id;
        //        }
            $i=1;
        foreach (
            DB::connection('staging')
                ->table('tbl_assignment_log')
                ->where('student_id', '!=', ' ')
                ->groupBy('process_id')
                ->orderBy('id')
                ->cursor()
            as $log
        ) {
            echo $i++ ."\n";
            try {
                $assignmentLogId = AssignmentLog::query()->insertGetId([
                    'id' => $log->id,
                    'process_id' => $log->process_id,
                    'assignment_type' => $log->assignment_type,
                    'server_request' => $log->server_request,
                    'csv_file_location' => $log->csv_file_location,
                    'created_by' => $log->added_by ?? 1,
                    'created_at' => $log->added_date
                ]);
                $processLogs = DB::connection('staging')
                    ->table('tbl_assignment_log')
                    ->where('process_id', '=', $log->process_id)
                    ->where('student_id', '!=', ' ')
                    ->orderBy('id')
                    ->cursor();
                if ($processLogs->count() > 0) {
                    foreach ($processLogs as $processLog) {
                        AssignmentLogMapping::query()->insert([
                            'assignment_log_id' => $assignmentLogId,
                            'assignment_id' => $processLog->assignment_id,
                            'enrollment_id' => $processLog->enrollment_id,
                            'student_name' => $processLog->studentName,
                            'student_email' => $processLog->studentEmailID,
                            'student_id' => Str::after(
                                $processLog->student_id,
                                '/'
                            ),
                            'assignment_code' => $processLog->assignment_code,
                            'assignment_type' => ($processLog->assignment_type_id = 1
                                ? Assignment::TYPE_WRITTEN
                                : Assignment::TYPE_SUBJECTIVE),
                            'sent_status' => $processLog->sent_status,
                            'created_at' => $log->added_date
                        ]);
                    }
                }
                unset($log);
                unset($assignmentLogId);
                unset($processLogs);
                
            } catch (QueryException $e) {
                Log::channel('live-data-migration')->info($e->getMessage());
            }

            //$this->displayMemoryUses('in loop '. $i );
        }
        $this->alert('Assignment logs migration ended ');
    }

    private function assignmentLogsWithStudentIdContainsSpaceMigration(): void
    {
        $this->alert(
            'assignment logs with student id contains space migration Started '
        );

        $this->displayMemoryUses('Starting Migration');

        foreach (
            DB::connection('staging')
                ->table('tbl_assignment_log')
                ->where('student_id', '=', ' ')
                ->groupBy('process_id')
                ->orderBy('id')
                ->cursor()
            as $log
        ) {
            try {
                $assignmentLogId = AssignmentLog::query()->insertGetId([
                    'id' => $log->id,
                    'process_id' => $log->process_id,
                    'assignment_type' => $log->assignment_type,
                    'server_request' => $log->server_request,
                    'csv_file_location' => $log->csv_file_location,
                    'created_by' => $log->added_by ?? 1,
                    'created_at' => $log->added_date
                ]);
                $processLogs = DB::connection('staging')
                    ->table('tbl_assignment_log')
                    ->where('process_id', '=', $log->process_id)
                    ->where('student_id', '=', ' ')
                    ->orderBy('id')
                    ->cursor();
                if ($processLogs->count() > 0) {
                    foreach ($processLogs as $processLog) {
                        $student = Student::query()
                            ->where('email', $processLog->studentEmailID)
                            ->first();
                        if ($student) {
                            AssignmentLogMapping::query()->insert([
                                'assignment_log_id' => $assignmentLogId,
                                'assignment_id' => $processLog->assignment_id,
                                'enrollment_id' => $processLog->enrollment_id,
                                'student_name' => $processLog->studentName,
                                'student_email' => $processLog->studentEmailID,
                                'student_id' => $student->id,
                                'assignment_code' => $processLog->assignment_code,
                                'assignment_type' => ($processLog->assignment_type_id = 1
                                    ? Assignment::TYPE_WRITTEN
                                    : Assignment::TYPE_SUBJECTIVE),
                                'sent_status' => $processLog->sent_status,
                                'created_at' => $log->added_date
                            ]);
                        }
                    }
                }
                unset($log);
                $this->displayMemoryUses('in loop');
            } catch (QueryException $e) {
                Log::channel('live-data-migration')->info($e->getMessage());
            }
        }
        $this->alert(
            'assignment logs with student id contains space migration ended '
        );
    }
}
