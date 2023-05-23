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
        $blockedSlots = PerformanceCoachBlockSlot::all();

        // run a foreach loop on the query builder and check if the there is any exact match of the data in the database then delete it.
        foreach ($blockedSlots as $item) {
            PerformanceCoachBlockSlot::query()
                ->where('id', '!=', $item->id)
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
                ->delete();
        }

        $performances = PerformanceCoachBlockSlot::all();

        foreach ($performances as $performance) {
            $start_date = $performance->start_date;
            $end_date = $performance->end_date;

            // Check if there are any overlapping records
            $overlappingRecords = PerformanceCoachBlockSlot::where(
                'id',
                '!=',
                $performance->id
            )
                ->where(
                    'performance_coach_id',
                    $performance->performance_coach_id
                )
                ->where('slot_id', $performance->slot_id)
                ->where(function ($query) use ($start_date, $end_date) {
                    $query
                        ->whereRaw('? BETWEEN start_date AND end_date', [
                            $start_date
                        ])
                        ->whereRaw('? BETWEEN start_date AND end_date', [
                            $end_date
                        ]);
                })
                ->first();

            if ($overlappingRecords) {
                echo 'sen 1 > new : ' .
                    $overlappingRecords->id .
                    ' old: ' .
                    $performance->id .
                    "\n";
                $performance->delete();
            }
            echo 'sen 1 > not found' . PHP_EOL;
        }

        $performances = PerformanceCoachBlockSlot::all();

        foreach ($performances as $performance) {
            $end_date = $performance->end_date;

            // Check if there are any overlapping records
            $overlappingRecords = PerformanceCoachBlockSlot::query()
                ->where(function ($query) use ($performance, $end_date) {
                    $query
                        ->where('id', '!=', $performance->id)
                        ->where(
                            'performance_coach_id',
                            $performance->performance_coach_id
                        )
                        ->where('slot_id', $performance->slot_id)
                        ->whereRaw('? BETWEEN start_date AND end_date', [
                            $end_date
                        ]);
                })
                ->first();

            if ($overlappingRecords) {
                // check if the start date fo $overlappingRecords is greater than only one day from the start date of $performance
                $startDate = Carbon::parse($overlappingRecords->start_date);
                $endDate = Carbon::parse($performance->start_date)->addDay();
                if ($startDate->greaterThan($endDate)) {
                    continue;
                }
                echo 'sen 2 > new : ' .
                    $overlappingRecords->id .
                    ' old: ' .
                    $performance->id .
                    "\n";
                $overlappingRecords->update([
                    'start_date' => $performance->start_date
                ]);
                $performance->delete();
            }
            echo 'sen 2 > not found' . PHP_EOL;
        }

        return 0;
    }
}
