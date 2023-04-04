<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WeekdaySeeder extends Seeder
{
    public function run()
    {
        DB::insert("INSERT INTO `week_days` (`name`) VALUES
                            ('Monday'),
                            ('Tuesday'),
                            ('Wednesday'),
                            ('Thursday'),
                            ('Friday'),
                            ('Saturday'),
                            ('Sunday')");
    }
}
