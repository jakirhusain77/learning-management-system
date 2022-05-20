<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer as EntitiesKnowAboutLawsikhoStudentAnswer;

class KnowAboutLawsikhoStudentAnswer extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        EntitiesKnowAboutLawsikhoStudentAnswer::factory()
            ->count(3)
            ->create();
    }
}
