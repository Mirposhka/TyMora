<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $user = User::updateOrCreate(
            ['email' => 'admin@tymora.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make('Tymora@2026'),
            ]
        );

        $role = Role::updateOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator']
        );

        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->call(DemoDataSeeder::class);
    }
}
