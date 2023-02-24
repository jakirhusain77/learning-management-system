<?php

namespace Modules\PerformanceCoach\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;
use Modules\PerformanceCoach\Entities\PerformanceCoachSuspendedCategory;

class PerformanceCoachDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        Model::unguard();
        $categories = collect([
            'Introduction and Agreement',
            'Discovery',
            'Roadmap',
            'Support and Challenge',
            'Follow-up'
        ]);
        $categories->each(static function ($category) {
            PerformanceCoachCategory::query()->create([
                'name' => $category
            ]);
        });

        $suspendedCategories = collect([
            'Requested for a Roadmap journey to be put on hold',
            'The student Cancelled the call',
            'Student unavailable on a booked call',
            'Student Busy, Call back later'
        ]);

        $suspendedCategories->each(static function ($category) {
            PerformanceCoachSuspendedCategory::query()->create([
                'name' => $category
            ]);
        });


        $this->call(PerformanceCoachSlotTableSeeder::class);
    }
}
