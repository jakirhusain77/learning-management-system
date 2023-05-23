<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;

class PerformanceCoachBlockedSlotDataSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'performance-coach:blocked-slot-data-sync';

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
        $blockedSlots = PerformanceCoachBlockSlot::query()->lazy(200);

        // run a foreach loop on the query builder and check if the there is any exact match of the data in the database then delete it.
        foreach ($blockedSlots as $item) {
            $slots = PerformanceCoachBlockSlot::query()
                ->where(
                    fn($query) => $query
                        ->where(
                            'performance_coach_id',
                            $item->performance_coach_id
                        )
                        ->where('start_date', $item->start_date)
                        ->where('end_date', $item->end_date)
                        ->where('slot_id', $item->slot_id)
                )
                ->get();
            if ($slots->count() > 1) {
                $slots->first()->delete();
            }
        }

        return 0;
    }
}
