<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Topic\Entities\Topic;

class TopicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::factory()->create();
        Topic::factory()
            ->hasDocDetail(3)
            ->count(10)
            ->create(['created_by' => $user->id]);
    }
}
