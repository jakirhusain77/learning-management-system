<?php

namespace App\Console\Commands;

use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Log;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasonsMapping;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReasonMaping;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReasonMaping;

class MigrateLiveCSATForm extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-csats';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will migrate csat\'s and nps\'s live database';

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
        //Migrate NPS Form
       // $this->npsMigrations();

        //Migrate Evaluator CSAT
       // $this->evaluatorCSATMigrations();

        //Migrate Assignment CSAT
       // $this->assignmentCSATMigrations();

        //Migrate Class CSAT
        // $this->classCSATMigrations();

        return 0;
    }

    private function npsMigrations() : void
    {
        $this->alert('NPS migration Started ');

        foreach (DB::connection('staging')->table('tbl_nps_form')->cursor() as $value) {
            try {
                $newNPS = $this->insertNewNPS($value);

                $npsFormReasonMaping = DB::connection('staging')
                    ->table('tbl_nps_form_reason_maping')
                    ->where('nps_id', '=', $value->id)
                    ->cursor();

                if($npsFormReasonMaping){
                    foreach($npsFormReasonMaping as $npsFormReasonMapingVal){
                        NPSFormReasonMaping::query()->create([
                            'id'            => $npsFormReasonMapingVal->id,
                            'nps_id'        => $npsFormReasonMapingVal->nps_id,
                            'reason_id'     => $npsFormReasonMapingVal->reason_id,
                            'created_at'    => now(),
                            'updated_at'    => now()
                        ]);
                    }
                }

            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('NPS migration ended ');
    }

    /**
     * @param mixed $value
     * @return Builder|Model
     */
    private function insertNewNPS(mixed $value): Builder|Model
    {
        return NPSForm::query()->create([
            'id'            => $value->id,
            'student_id'    => $value->student_id,
            'enrollment_id' => $value->enrollment_id,
            'course_id'     => $value->course_id,
            'batch_id'      => $value->batch_id,
            'survey_type'   => $value->survey_type,
            'rating'        => $value->rating,
            'reason'        => $value->reason,
            'experience'    => $value->experience,
            'suggestions'   => $value->suggestions,
            'created_at'    => $value->created_at,
            'updated_at'    => $value->created_at
        ]);
    }

    public function evaluatorCSATMigrations() : void
    {
        $this->alert('Evaluator CSAT migration Started ');

        foreach (DB::connection('staging')->table('tbl_evaluator_csat_form')->cursor() as $value) {
            try {
                $newEvaluatorCSAT = $this->insertNewEvaluatorCSAT($value);

                $evaluatorCSATFormReasonMaping = DB::connection('staging')
                    ->table('tbl_evaluator_csat_form_reason_maping')
                    ->where('csat_id', '=', $value->id)
                    ->cursor();

                if($evaluatorCSATFormReasonMaping){
                    foreach($evaluatorCSATFormReasonMaping as $evaluatorCSATFormReasonMapingVal){
                        EvaluatorCSATFormReasonMaping::query()->create([
                            'id'            => $evaluatorCSATFormReasonMapingVal->id,
                            'csat_id'       => $evaluatorCSATFormReasonMapingVal->csat_id,
                            'reason_id'     => $evaluatorCSATFormReasonMapingVal->reason_id,
                            'created_at'    => now(),
                            'updated_at'    => now()
                        ]);
                    }
                }

            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Evaluator CSAT migration ended ');
    }

     /**
     * @param mixed $value
     * @return Builder|Model
     */
    private function insertNewEvaluatorCSAT(mixed $value): Builder|Model
    {
        return EvaluatorCSATForm::query()->create([
            'id'            => $value->id,
            'student_id'    => $value->student_id,
            'result_id'     => $value->result_id,
            'evaluator_id'  => $value->evaluator_id,
            'rating'        => $value->rating,
            'other_option'  => $value->other_option,
            'comment'       => $value->comment,
            'status'        => $value->status,
            'created_at'    => $value->created_at,
            'updated_at'    => $value->created_at
        ]);
    }

    public function assignmentCSATMigrations() : void
    {
        $this->alert('Assignment CSAT migration Started ');
        foreach (DB::connection('staging')->table('tbl_csat_form')->cursor() as $value) {
            try {
                $newAssignmentCSAT = $this->insertNewAssignmentCSAT($value);

                $assignmentFormReasonMaping = DB::connection('staging')
                    ->table('tbl_csat_form_reason_maping')
                    ->where('csat_id', '=', $value->id)
                    ->cursor();

                if($assignmentFormReasonMaping){
                    foreach($assignmentFormReasonMaping as $assignmentFormReasonMapingVal){
                        AssignmentCSATFormReasonsMapping::query()->create([
                            'id'            => $assignmentFormReasonMapingVal->id,
                            'csat_id'       => $assignmentFormReasonMapingVal->csat_id,
                            'reason_id'     => $assignmentFormReasonMapingVal->reason_id,
                            'created_at'    => now(),
                            'updated_at'    => now()
                        ]);
                    }
                }

            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Assignment CSAT migration ended ');
    }

    /**
     * @param mixed $value
     * @return Builder|Model
     */
    private function insertNewAssignmentCSAT(mixed $value): Builder|Model
    {
        return AssignmentCSATForm::query()->create([
            'id'               => $value->id,
            'student_id'       => $value->student_id,
            'enrollment_id'    => $value->enrollment_id,
            'assignment_id'    => $value->assignment_id,
            'course_id'        => $value->course_id,
            'batch_id'         => $value->batch_id,
            'package_id'       => $value->package_id,
            'rating'                    => $value->rating,
            // 'other'                    => $value->status,
            'comment'          => $value->comment,
            'created_at'       => $value->created_at,
            'updated_at'       => $value->created_at
        ]);
    }

    public function classCSATMigrations() : void
    {
        $this->alert('Class CSAT migration Started ');

        foreach (DB::connection('staging')->table('tbl_class_csat_form')->cursor() as $value) {
            try {
                $newClassCSAT = $this->insertNewClassCSAT($value);

                $classCSATFormReasonMaping = DB::connection('staging')
                    ->table('tbl_class_csat_form_reason_maping')
                    ->where('csat_id', '=', $value->id)
                    ->cursor();

                if($classCSATFormReasonMaping){
                    foreach($classCSATFormReasonMaping as $classCSATFormReasonMapingVal){
                        ClassCSATFormReasonMaping::query()->create([
                            'id'            => $classCSATFormReasonMapingVal->id,
                            'csat_id'       => $classCSATFormReasonMapingVal->csat_id,
                            'reason_id'     => $classCSATFormReasonMapingVal->reason_id,
                            'created_at'    => now(),
                            'updated_at'    => now()
                        ]);
                    }
                }

            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Class CSAT migration ended ');
    }

    /**
     * @param mixed $value
     * @return Builder|Model
     */
    private function insertNewClassCSAT(mixed $value): Builder|Model
    {
        return ClassCSATForm::query()->create([
            'id'                        => $value->id,
            'student_id'                => $value->student_id,
            'class_date_relation_id'    => $value->class_date_relation_id,
            'rating'                    => $value->rating,
            'other_opinion'             => $value->other_option,
            'comment'                   => $value->comment,
            'status'                    => $value->status,
            'created_at'                => $value->created_at,
            'updated_at'                => $value->created_at
        ]);
    }
}
