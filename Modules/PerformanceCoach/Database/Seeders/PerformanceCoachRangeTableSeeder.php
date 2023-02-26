<?php

namespace Modules\PerformanceCoach\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Modules\PerformanceCoach\Entities\PerformanceCoachRange;

class PerformanceCoachRangeTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        Model::unguard();
        $arrayOfRanges = collect([
            '09:00:00',
            '10:00:00',
            '11:00:00',
            '12:00:00',
            '13:00:00',
            '14:00:00',
            '15:00:00',
            '16:00:00',
            '17:00:00',
            '18:00:00',
            '19:00:00',
            '20:00:00',
            '21:00:00',
            '22:00:00'
        ]);
        $ranges = $arrayOfRanges->map(static function ($range) {
            return [
                'range_time' => $range,
                'created_at' => now(),
                'updated_at' => now()
            ];
        });

        PerformanceCoachRange::query()->insert($ranges->toArray());
    }
}
