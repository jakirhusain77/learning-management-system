<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Notification\Entities\PackageNotification;

class PackageNotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        PackageNotification::factory()
            ->count(3)
            ->create();
    }
}
