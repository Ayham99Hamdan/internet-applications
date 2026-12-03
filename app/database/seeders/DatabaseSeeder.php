<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        $this->call([RolesAndPermissionsSeeder::class,LargeDataSeeder::class]);
        $user = User::create([
            'f_name' => 'Admin',
            'l_name' => 'Admin',
            'mobile' => '+963999999999',
            'password' => bcrypt('BAS!@#2026#@!BAS')
        ]);

        $user->assignRole('admin');
    }
}
