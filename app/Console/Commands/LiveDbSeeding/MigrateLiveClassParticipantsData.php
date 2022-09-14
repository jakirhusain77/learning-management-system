<?php

namespace App\Console\Commands\LiveDbSeeding;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Class\Entities\ClassParticipants;

class MigrateLiveClassParticipantsData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-class-participants';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function displayMemoryUses($title)
    {

        $size = memory_get_usage(true);
        $unit = array('b', 'kb', 'mb', 'gb', 'tb', 'pb');
        $result = @round($size / pow(1024, ($i = floor(log($size, 1024)))), 2) . ' ' . $unit[$i];
        $this->info('Memory Uses: ' . $title . ' : ' . $result);
    }

    public function cleanUpMemory()
    {
        gc_collect_cycles();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Class Participants Migrations
        $this->classParticipantsMigrations();

        return 0;
    }

    private function classParticipantsMigrations(): void
    {
        $this->displayMemoryUses("Class Participant ");
        $this->alert('Class Participants Migrations Started ');


        foreach (DB::connection('staging')
                     ->table('tbl_classes_participants')
                     ->orderBy('id')
                     ->cursor() as $participant) {
            try {
                $this->createParticipants($participant);
            } catch (QueryException $e) {
                //$this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                //$this->newLine(1);
            }
            unset($participant);
            $this->displayMemoryUses("In Loop");
        }
        $this->displayMemoryUses("Class Participant end");
        $this->alert('Class Participants1 To 50000 Migrations ended ');
    }

    /**
     * @param mixed $participant
     * @return void
     */
    private function createParticipants(mixed $participant): void
    {
        ClassParticipants::query()->create([
            'id' => $participant->id,
            'student_id' => $participant->student_id,
            'zoom_meetng_id' => $participant->zoom_meetng_id,
            'class_id' => $participant->class_id,
            'zoom_user_id' => $participant->zoom_user_id,
            'name' => $participant->name,
            'email' => $participant->email,
            'join_time' => $participant->join_time,
            'leave_time' => $participant->leave_time,
            'duration' => $participant->duration,
            'is_attended' => $participant->is_attended,
            'classDate' => $participant->classDate,
            'filled_up_csat' => $participant->filled_up_csat,
            'timeMappingId' => $participant->timeMappingId,
            'created_at' => $participant->classDate,
        ]);
    }


}
