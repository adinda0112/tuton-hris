<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $users = [
            [
                'name' => 'Owner CV TUTON',
                'email' => 'owner@tuton.test',
                'role' => 'owner',
            ],
            [
                'name' => 'Admin Office',
                'email' => 'office@tuton.test',
                'role' => 'office',
            ],
            [
                'name' => 'Karyawan Demo',
                'email' => 'karyawan@tuton.test',
                'role' => 'employee',
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrNew([
                'email' => $data['email'],
            ]);

            if ($user->exists || ! $this->command?->getInput()->isInteractive()) {
                continue;
            }

            $password = $this->command->secret('Masukkan sandi sementara untuk '.$data['name']);
            Validator::make(
                ['password' => $password],
                ['password' => ['bail', 'required', 'string', 'regex:/\A[^\x00]{1,72}\z/s', Password::min(16)->mixedCase()->numbers()->symbols()]],
            )->validate();

            $user->name = $data['name'];
            $user->role = $data['role'];
            $user->password = $password;
            $user->must_change_password = true;
            $user->email_verified_at = now();

            $user->save();
        }
    }
}
