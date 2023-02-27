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
            'email' => 'admin@ipleaders.in',
            'first_name' => 'Umair',
            'email_verified_at' => now(),
            'status' => User::USER_APPROVED,
            'forum_text' => 'va.h08ma6eedBWDrSwRP-qWQOAY92u4Bq7E.LpAxYw.a9dXBUf'
        ]);
        $user->assignRole('super-admin');

        User::factory()
            ->hasPackages(2)
            ->hasTopics(2)
            ->hasFaqs(2)
            ->hasCourses(2)
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function (User $user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('evaluator');
            });
        User::factory()
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('student coach');
            });
        User::factory()
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('writing coach');
            });
        User::factory()
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('career guide');
            });
        User::factory()
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('placements team');
            });
        User::factory()
            ->count(3)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('freelancing team');
            });
    }
}
