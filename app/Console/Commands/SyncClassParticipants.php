<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Class\Entities\ClassOccurranceDate;

class SyncClassParticipants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'class:sync-participants';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync all the class participants from zoom api';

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
        $this->syncClassParticipants();
        return 0;
    }

    private function syncClassParticipants(): void
    {
        $classes = ClassOccurranceDate::query()
            ->where('zoom_sync', ClassOccurranceDate::PENDING)
            ->whereDate('class_start', '<=', today());

        foreach ($classes as $class) {
            $class->classOccurrenceDate->zoom_sync = ClassOccurranceDate::RUNNING;
            $class->classOccurrenceDate->save();

            \Modules\Class\Jobs\SyncClassParticipants::dispatchSync($class);
        }
    }
}
