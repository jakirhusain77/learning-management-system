<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Notification\Entities\NotificationChannel;

class NotificationChannelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        NotificationChannel::factory()
            ->count(1)
            ->create();
    }
}
