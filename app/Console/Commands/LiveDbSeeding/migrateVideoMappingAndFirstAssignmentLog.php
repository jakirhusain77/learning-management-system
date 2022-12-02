<?php

namespace App\Console\Commands\LiveDbSeeding;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\TopicDocDetail;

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
    public function handle(): int
    {
        // $this->localDBClean();

        DB::disableQueryLog();
        DB::connection('staging')->disableQueryLog();

        // First Assignment Send Log Migrations
        $this->firstAssignmentSendLogMigrations();
        $this->studentResultVideoMigration();
        $this->featureAssignmentMigration();
        $this->booksDeliveryLog();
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

    public function featureAssignmentMigration(): void
    {
        $this->alert('Feature Assignment Migrations Started ');

        foreach (
            DB::connection('staging')
                ->table('tbl_course_featured_assignment_mapping')
                ->orderBy('id')
                ->cursor()
            as $featureAssignment
        ) {
            try {
                CourseFeaturedAssignmentMapping::query()->insert([
                    'id' => $featureAssignment->id,
                    'course_id' => $featureAssignment->id_course,
                    'result_id' => $featureAssignment->id_result,
                    'assignment_id' => $featureAssignment->assignment_code,
                    'topic_id' => $featureAssignment->topic_id,
                    'status' =>
                        $featureAssignment->status === 'A'
                            ? CourseFeaturedAssignmentMapping::ACTIVE
                            : CourseFeaturedAssignmentMapping::INACTIVE,
                    'created_by' => $featureAssignment->id_added_by,
                    'updated_by' => $featureAssignment->id_modified_by,
                    'created_at' => $featureAssignment->added_date,
                    'updated_at' => $featureAssignment->modifyed_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
    }

    public function studentResultVideoMigration(): void
    {
        $this->alert('Result Video Migrations Started ');

        foreach (
            DB::connection('staging')
                ->table('tbl_student_vedio_mapping')
                ->orderBy('id')
                ->cursor()
            as $studentVideo
        ) {
            try {
                StudentResultVideoMapping::query()->insert([
                    'id' => $studentVideo->id,
                    'student_id' => $studentVideo->student_id,
                    'assignment_id' => $studentVideo->assign_id,
                    'evaluator_id' => $studentVideo->evaluator_id,
                    'course_id' => $studentVideo->course_id,
                    'result_id' => $studentVideo->result_id,
                    'rating_value' => $studentVideo->rating_value,
                    'comment' => $studentVideo->comment,
                    'created_at' => $studentVideo->added_date,
                    'updated_at' => $studentVideo->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
    }

    public function studentAssignmentVideoMigration(): void
    {
        $this->alert('Student Assignment Video Migrations Started ');

        foreach (
            DB::connection('staging')
                ->table('tbl_student_assignment_video_mapping')
                ->orderBy('id')
                ->cursor()
            as $studentAssignmentVideoRating
        ) {
            try {
                $topicDocDetail = TopicDocDetail::query()
                    ->where(
                        'link',
                        '=',
                        $studentAssignmentVideoRating->video_url
                    )
                    ->where(
                        'topic_id',
                        '=',
                        $studentAssignmentVideoRating->assignment_topic
                    )
                    ->first();

                if ($topicDocDetail) {
                    StudentAssignmentVideoMapping::query()->insert([
                        'id' => $studentAssignmentVideoRating->id,
                        'student_id' =>
                            $studentAssignmentVideoRating->student_id,
                        'topic_doc_details_id' => $topicDocDetail->id,
                        'comment' => $studentAssignmentVideoRating->result_id,
                        'rating' => $studentAssignmentVideoRating->rating_value,
                        'created_at' =>
                            $studentAssignmentVideoRating->added_date,
                        'updated_at' =>
                            $studentAssignmentVideoRating->modified_date
                    ]);
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
    }

    public function booksDeliveryLog(): void
    {
        $this->alert('Books Delivery Logs Migration Started');

        foreach (
            DB::connection('staging')
                ->table('tbl_book_delivery_log_v2')
                ->orderBy('id')
                ->lazy(200)
            as $log
        ) {
            try {
                BookDeliveryLog::query()->insert([
                    'enrollment_id' => $log->enrollment_id,
                    'book_id' => $log->book_id,
                    'bootcamp_id' => $log->bootcamp_id,
                    'student_id' => $log->student_id,
                    'course_id' => $log->course_id,
                    'student_code' => $log->student_code,
                    'student_name' => $log->student_name,
                    'phone_number' => $log->phone_number,
                    'student_email' => $log->student_email,
                    'course_type' => $log->course_type,
                    'batch' => $log->batch,
                    'course_or_bootcamp_name' => $log->course_or_bootcamp_name,
                    'sku' => $log->sku,
                    'book_name' => $log->book_name,
                    'address' => $log->address,
                    'city' => $log->city,
                    'state' => $log->state,
                    'country' => $log->country,
                    'pin_code' => $log->pin_code,
                    'is_sent' =>
                        $log->is_sent == 'Y'
                            ? BookDeliveryLog::SENT
                            : BookDeliveryLog::NOT_SENT,
                    'sent_on' => $log->sent_on,
                    'is_deliverable' =>
                        $log->is_deliverable == 'Y'
                            ? BookDeliveryLog::DELIVERABLE
                            : BookDeliveryLog::NOT_DELIVERABLE,
                    'created_at' => $log->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
    }
}
