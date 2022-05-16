<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Notification\Entities\NotificationComment;

class NotificationCommentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        NotificationComment::factory()
            ->count(3)
            ->create();
    }
}
