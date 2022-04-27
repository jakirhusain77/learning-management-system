<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Notification\Entities\Notification;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Notification::factory()
            ->count(3)
            ->create();
    }
}
