<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local development accounts: three per role (PRD §13.3).
 * Emails are {role}{n}@supportiq.test, e.g. admin1@supportiq.test.
 * All use the dev-only password below. Never run this seeder in production.
 */
class UserSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        $names = [
            Role::Admin->value => ['Hina Raza', 'Omar Siddiqui', 'Sana Malik'],
            Role::Agent->value => ['Bilal Ahmed', 'Ayesha Khan', 'Usman Tariq'],
            Role::Customer->value => ['Sara Iqbal', 'Ali Hassan', 'Fatima Noor'],
        ];

        $password = Hash::make(self::PASSWORD);

        foreach ($names as $role => $people) {
            foreach ($people as $i => $name) {
                $user = User::firstOrNew(['email' => sprintf('%s%d@supportiq.test', $role, $i + 1)]);

                $user->forceFill([
                    'name' => $name,
                    'password' => $password,
                    'role' => Role::from($role),
                    'is_active' => true,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }
        }
    }
}
