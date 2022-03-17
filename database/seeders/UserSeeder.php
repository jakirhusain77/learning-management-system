<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::factory()->create([
            'email' => 'admin@admin.com',
            'first_name' => 'Umair',
            'email_verified_at' => null
        ]);
        $user->assignRole('super-admin');
        User::factory()
            ->hasPackages(5)
            ->hasTopics(5)
            ->hasFaqs(5)
            ->hasCourses(5)
            ->count(10)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->hasPackages(2)
            ->hasTopics(2)
            ->hasFaqs(2)
            ->hasCourses(2)
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('evaluator');
            });
    }
}
