<?php

namespace Modules\PerformanceCoach\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;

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
    }
}
