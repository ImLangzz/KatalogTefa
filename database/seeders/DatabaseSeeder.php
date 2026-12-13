<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminConfig = config('services.tefa_admin');

        if (
            ! is_string($adminConfig['name'])
            || trim($adminConfig['name']) === ''
            || mb_strlen($adminConfig['name']) > 120
            || ! is_string($adminConfig['email'])
            || filter_var($adminConfig['email'], FILTER_VALIDATE_EMAIL) === false
            || ! is_string($adminConfig['password'])
            || mb_strlen($adminConfig['password']) < 12
        ) {
            throw new RuntimeException('Set a valid TEFA_ADMIN_EMAIL and a TEFA_ADMIN_PASSWORD of at least 12 characters before seeding.');
        }

        User::updateOrCreate(
            ['email' => $adminConfig['email']],
            [
                'name' => $adminConfig['name'],
                'password' => Hash::make($adminConfig['password']),
                'role' => 'admin',
            ],
        );
    }
}
