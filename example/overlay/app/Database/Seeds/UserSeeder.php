<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Alice also exists in Keycloak (demo-realm.json). Erin only exists here, with her own
 * password: `php spark keycloak:import-users` copies her into Keycloak with that password.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $users = $this->db->table('users');

        foreach ([
            ['Alice Admin', 'alice@example.com', 'password'],
            ['Erin Example', 'erin@example.com', 'erin-ci4-secret'],
        ] as [$name, $email, $password]) {
            if ($users->where('email', $email)->countAllResults() === 0) {
                $users->insert([
                    'name' => $name,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_BCRYPT),
                    'email_verified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
