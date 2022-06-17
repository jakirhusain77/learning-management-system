<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Class\Entities\ClassParticipants;

class MigrateLiveClassParticipants50kTo100KData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-class-participants-50k-to-100k';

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
        $this->classParticipants50000To100000Migrations();
        return 0;
    }

    private function classParticipants50000To100000Migrations(): void
    {
        $this->alert('Class Participants 50000 To 100000 Migrations Started ');

        foreach (DB::connection('staging')
                     ->table('tbl_classes_participants')
                     ->where('id', '>', 50000)
                     ->where('id', '<=', 100000)
                     ->orderBy('id')
                     ->cursor() as $participant) {
            try {
                $this->createParticipants($participant);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Class Participants 50000 To 100000 Migrations ended ');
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
            'created_at' => $participant->classDate,
        ]);
    }

}
