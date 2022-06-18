<?php

namespace App\Console\Commands;

use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Log;
use Modules\NPS\Entities\NPSForm;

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
        $this->npsMigrations();

        return 0;
    }

    private function npsMigrations() : void
    {
        $this->alert('NPS migration Started ');


        $nps = DB::connection('staging')
            ->table('tbl_nps_form')
            ->cursor();

        foreach ($nps as $value) {
            try {
                $newNPS = $this->insertNewNPS($value);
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
            'id' => $value->id,
            'student_id' => $value->student_id,
            'enrollment_id' => $value->enrollment_id,
            'course_id' => $value->course_id,
            'batch_id' => $value->batch_id,
            'survey_type' => $value->survey_type,
            'rating' => $value->rating,
            'reason' => $value->reason,
            'experience' => $value->experience,
            'suggestions' => $value->suggestions,
            'created_at' => $value->created_at,
            'updated_at' => $value->created_at
        ]);
    }
}
