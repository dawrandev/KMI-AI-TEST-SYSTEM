<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $students = [
            [
                'login'     => 'dawranbek',
                'password'  => \Illuminate\Support\Facades\Hash::make('password123'),
                'full_name' => 'Dawranbek Sipatdinov',
                'group_id'  => 1,
            ],
        ];

        foreach ($students as $data) {
            $user = \App\Models\User::firstOrCreate(
                ['login' => $data['login']],
                ['password' => $data['password'], 'role' => 'student']
            );

            \App\Models\Student::firstOrCreate(
                ['user_id' => $user->id],
                ['group_id' => $data['group_id'], 'full_name' => $data['full_name']]
            );
        }
    }
}
