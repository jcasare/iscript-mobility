<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL', 'admin@iscript.test');
        $password = env('SUPER_ADMIN_PASSWORD', 'changeme123!');
        $name = env('SUPER_ADMIN_NAME', 'Super Admin');

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );

        $user->syncRoles(['super_admin']);

        $this->command->info("Super admin: {$email}");

        if ($password === 'changeme123!') {
            $this->command->warn('Default password in use. Set SUPER_ADMIN_PASSWORD in .env before any non-local deploy.');
        }
    }
}
