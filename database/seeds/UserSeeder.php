<?php

use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Create a development administrator only when explicit seed credentials
     * are configured. Existing accounts and their passwords are never changed.
     */
    public function run()
    {
        if (app()->environment('production')) {
            $this->command->warn('UserSeeder skipped in production.');
            return;
        }

        $email = env('SEED_ADMIN_EMAIL');
        $password = env('SEED_ADMIN_PASSWORD');
        if (!$email || !$password) {
            $this->command->info('No seed administrator created. Set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD to create one.');
            return;
        }

        // if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
        //     $this->command->error('Set a valid SEED_ADMIN_EMAIL and a SEED_ADMIN_PASSWORD of at least 12 characters.');
        //     return;
        // }

        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => env('SEED_ADMIN_NAME', 'Site'),
                'lname' => env('SEED_ADMIN_LAST_NAME', 'Administrator'),
                'role_as' => 'admin',
                'avatar' => 'avatar.png',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );
    }
}
