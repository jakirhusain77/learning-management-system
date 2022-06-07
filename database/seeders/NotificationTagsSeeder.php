<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Notification\Entities\NotificationTags;

class NotificationTagsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        NotificationTags::factory()->create([
            'title' => NotificationTags::TAG1,
            'created_by' => User::factory()
        ]);
        NotificationTags::factory()->create([
            'title' => NotificationTags::TAG2,
            'created_by' => User::factory()
        ]);
        NotificationTags::factory()->create([
            'title' => NotificationTags::TAG3,
            'created_by' => User::factory()
        ]);
        NotificationTags::factory()->create([
            'title' => NotificationTags::TAG4,
            'created_by' => User::factory()
        ]);
        NotificationTags::factory()->create([
            'title' => NotificationTags::TAG5,
            'created_by' => User::factory()
        ]);
    }
}
