<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = 'Sa40560@gmail.com';
        $user = \App\Models\User::where('email_lookup', \App\Models\User::emailLookupFor($email))->first()
            ?? new \App\Models\User();
        $user->fill([
            'name' => 'Admin User',
            'email' => $email,
            'password' => $email,
            'role' => 'admin',
            'branch_id' => 1,
            'must_change_password' => true,
        ]);
        $user->save();
    }
}
