<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\AssignmentTag\Entities\Tag;

class TagSeeder extends Seeder
{
    /**
     * @return void
     */
    public function run(): void
    {
        Tag::factory()
            ->forCreator()
            ->count(10)
            ->create();
    }
}
