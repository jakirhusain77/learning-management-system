<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Notification\Entities\NotificationCategory;

class NotificationCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        NotificationCategory::factory()
            ->count(3)
            ->create();
    }
}
