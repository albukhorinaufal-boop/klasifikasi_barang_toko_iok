<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{name?: mixed, email?: mixed, password?: mixed} $owner */
        $owner = config('auth.seed_accounts.owner', []);
        $email = trim((string) ($owner['email'] ?? ''));
        $name = trim((string) ($owner['name'] ?? ''));
        $password = (string) ($owner['password'] ?? '');

        if ($email === '' || $name === '' || $password === '') {
            throw new RuntimeException(
                'OWNER_NAME, OWNER_EMAIL, dan OWNER_PASSWORD wajib diisi di file .env sebelum menjalankan OwnerSeeder.'
            );
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => UserRole::Owner,
                'email_verified_at' => now(),
            ],
        );
    }
}
