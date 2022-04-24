<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Class\Entities\ClassCourseBatch;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassParticipants;

class ClassSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Classes::factory()
        // ->count(10)
        // ->create();

        Classes::factory()
            ->count(10)
            ->hasclassExpert(2)
            ->hasclassHost()
            ->hasclassPackage()
            ->hasclassTopicAndType(3)
            ->create()
            ->each(static function ($classes) {
                ClassOccurranceDate::factory()
                                ->count(3)
                                ->create([
                                    'class_id' => $classes->id
                                ])
                                ->each(static function ($ClassOccurranceDate) {
                                    ClassParticipants::factory()->count(5)->create([
                                        'class_occurrance_date_id' => $ClassOccurranceDate->id
                                    ]);
                                });

                ClassCourseMapping::factory()
                            ->count(2)
                            ->create([
                                'class_id' => $classes->id
                            ])
                            ->each(static function ($ClassCourseMapping) {
                                ClassCourseBatch::factory()->count(2)->create([
                                    'class_course_mapping_id' => $ClassCourseMapping->id
                                ]);
                            });

            });
    }
}
