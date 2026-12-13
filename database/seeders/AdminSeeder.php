<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<int, array{name?: mixed, email?: mixed, password?: mixed}> $admins */
        $admins = config('auth.seed_accounts.admins', []);

        foreach ($admins as $index => $admin) {
            $name = trim((string) ($admin['name'] ?? ''));
            $email = trim((string) ($admin['email'] ?? ''));
            $password = (string) ($admin['password'] ?? '');

            if ($name === '' && $email === '' && $password === '') {
                continue;
            }

            if ($name === '' || $email === '' || $password === '') {
                $number = $index + 1;

                throw new RuntimeException(
                    "ADMIN_{$number}_NAME, ADMIN_{$number}_EMAIL, dan ADMIN_{$number}_PASSWORD wajib diisi lengkap di file .env sebelum menjalankan AdminSeeder."
                );
            }

            User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $password,
                    'role' => UserRole::Admin,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
