<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Topic\Database\factories\TopicDocDetailFactory;
use Modules\Topic\Entities\TopicDocDetail;

class TopicDocDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::factory()->create();
        TopicDocDetail::factory()
            ->count(20)
            ->create(['created_by' => $user->id]);
    }
}
