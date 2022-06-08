<?php

namespace Database\Seeders;

use App\Models\User;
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
        NotificationCategory::factory()->create([
            'title' => NotificationCategory::CATEGORY_1,
            'colour' => strtolower(NotificationCategory::CATEGORY_1),
            'created_by' => User::factory()
        ]);
        NotificationCategory::factory()->create([
            'title' => NotificationCategory::CATEGORY_2,
            'colour' => strtolower(NotificationCategory::CATEGORY_2),
            'created_by' => User::factory()
        ]);
        NotificationCategory::factory()->create([
            'title' => NotificationCategory::CATEGORY_3,
            'colour' => strtolower(NotificationCategory::CATEGORY_3),
            'created_by' => User::factory()
        ]);
        NotificationCategory::factory()->create([
            'title' => NotificationCategory::CATEGORY_4,
            'colour' => strtolower(NotificationCategory::CATEGORY_4),
            'created_by' => User::factory()
        ]);
        NotificationCategory::factory()->create([
            'title' => NotificationCategory::CATEGORY_5,
            'colour' => strtolower(NotificationCategory::CATEGORY_5),
            'created_by' => User::factory()
        ]);
    }
}
