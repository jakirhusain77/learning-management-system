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
            ->count(10)
            ->create(['email_verified_at' => null])
            ->each(function ($user) {
                $user->assignRole('admin');
            });
    }
}
