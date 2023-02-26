<?php

namespace Modules\PerformanceCoach\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;

class PerformanceCoachSlotTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        Model::unguard();
        $arrayOfSlots = collect([
            [
                'start_time' => '09:00',
                'end_time' => '09:15'
            ],
            [
                'start_time' => '09:15',
                'end_time' => '09:30'
            ],
            [
                'start_time' => '09:30',
                'end_time' => '09:45'
            ],
            [
                'start_time' => '09:45',
                'end_time' => '10:00'
            ],
            [
                'start_time' => '10:00',
                'end_time' => '10:15'
            ],
            [
                'start_time' => '10:15',
                'end_time' => '10:30'
            ],
            [
                'start_time' => '10:30',
                'end_time' => '10:45'
            ],
            [
                'start_time' => '10:45',
                'end_time' => '11:00'
            ],
            [
                'start_time' => '11:00',
                'end_time' => '11:15'
            ],
            [
                'start_time' => '11:15',
                'end_time' => '11:30'
            ],
            [
                'start_time' => '11:30',
                'end_time' => '11:45'
            ],
            [
                'start_time' => '11:45',
                'end_time' => '12:00'
            ],
            [
                'start_time' => '12:00',
                'end_time' => '12:15'
            ],
            [
                'start_time' => '12:15',
                'end_time' => '12:30'
            ],
            [
                'start_time' => '12:30',
                'end_time' => '12:45'
            ],
            [
                'start_time' => '12:45',
                'end_time' => '13:00'
            ],
            [
                'start_time' => '13:00',
                'end_time' => '13:15'
            ],
            [
                'start_time' => '13:15',
                'end_time' => '13:30'
            ],
            [
                'start_time' => '13:30',
                'end_time' => '13:45'
            ],
            [
                'start_time' => '13:45',
                'end_time' => '14:00'
            ],
            [
                'start_time' => '14:00',
                'end_time' => '14:15'
            ],
            [
                'start_time' => '14:15',
                'end_time' => '14:30'
            ],
            [
                'start_time' => '14:30',
                'end_time' => '14:45'
            ],
            [
                'start_time' => '14:45',
                'end_time' => '15:00'
            ],
            [
                'start_time' => '15:00',
                'end_time' => '15:15'
            ],
            [
                'start_time' => '15:15',
                'end_time' => '15:30'
            ],
            [
                'start_time' => '15:30',
                'end_time' => '15:45'
            ],
            [
                'start_time' => '15:45',
                'end_time' => '16:00'
            ],
            [
                'start_time' => '16:00',
                'end_time' => '16:15'
            ],
            [
                'start_time' => '16:15',
                'end_time' => '16:30'
            ],
            [
                'start_time' => '16:30',
                'end_time' => '16:45'
            ],
            [
                'start_time' => '16:45',
                'end_time' => '17:00'
            ],
            [
                'start_time' => '17:00',
                'end_time' => '17:15'
            ],
            [
                'start_time' => '17:15',
                'end_time' => '17:30'
            ],
            [
                'start_time' => '17:30',
                'end_time' => '17:45'
            ],
            [
                'start_time' => '17:45',
                'end_time' => '18:00'
            ],
            [
                'start_time' => '18:00',
                'end_time' => '18:15'
            ],
            [
                'start_time' => '18:15',
                'end_time' => '18:30'
            ],
            [
                'start_time' => '18:30',
                'end_time' => '18:45'
            ],
            [
                'start_time' => '18:45',
                'end_time' => '19:00'
            ],
            [
                'start_time' => '19:00',
                'end_time' => '19:15'
            ],
            [
                'start_time' => '19:15',
                'end_time' => '19:30'
            ],
            [
                'start_time' => '19:30',
                'end_time' => '19:45'
            ],
            [
                'start_time' => '19:45',
                'end_time' => '20:00'
            ],
            [
                'start_time' => '20:00',
                'end_time' => '20:15'
            ],
            [
                'start_time' => '20:15',
                'end_time' => '20:30'
            ],
            [
                'start_time' => '20:30',
                'end_time' => '20:45'
            ],
            [
                'start_time' => '20:45',
                'end_time' => '21:00'
            ],
            [
                'start_time' => '21:00',
                'end_time' => '21:15'
            ],
            [
                'start_time' => '21:15',
                'end_time' => '21:30'
            ],
            [
                'start_time' => '21:30',
                'end_time' => '21:45'
            ],
            [
                'start_time' => '21:45',
                'end_time' => '22:00'
            ]
        ]);
        $slots = $arrayOfSlots->map(static function ($slot) {
            return [
                'start_time' => $slot['start_time'],
                'end_time' => $slot['end_time'],
                'created_at' => now(),
                'updated_at' => now()
            ];
        });

        PerformanceCoachSlot::query()->insert($slots->toArray());
    }
}
