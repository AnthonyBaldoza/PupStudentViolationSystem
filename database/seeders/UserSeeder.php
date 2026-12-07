<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Creates one starter Student Council account and one starter Instructor account.
     * firstOrCreate means re-running the seeder never overwrites a changed password.
     *
     * CHANGE THESE PASSWORDS before the system holds any real data.
     */
    public function run(): void
    {
        $password = env('SEED_USER_PASSWORD', 'ChangeMe123!');

        User::firstOrCreate(
            ['email' => 'council@example.test'],
            [
                'name' => 'Student Council Officer',
                'password' => $password, // hashed automatically by the model cast
                'role' => User::ROLE_COUNCIL,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'instructor@example.test'],
            [
                'name' => 'Sample Instructor',
                'password' => $password,
                'role' => User::ROLE_INSTRUCTOR,
                'is_active' => true,
            ]
        );
    }
}