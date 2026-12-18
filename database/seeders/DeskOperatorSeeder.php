<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DeskOperatorSeeder extends Seeder
{
    public function run(): void
    {
        $operators = [
            [
                'name' => 'QA Lead',
                'email' => 'qa.lead@desk.local',
                'role' => 'qa_lead',
                'password' => 'admin',
            ],
            [
                'name' => 'QA Tester',
                'email' => 'qa.tester@desk.local',
                'role' => 'qa_engineer',
                'password' => 'admin',
            ],
            [
                'name' => 'Ops Approver',
                'email' => 'ops@desk.local',
                'role' => 'ops_approver',
                'password' => 'admin',
            ],
        ];

        foreach ($operators as $operator) {
            User::query()->updateOrCreate(
                ['email' => $operator['email']],
                [
                    'name' => $operator['name'],
                    'role' => $operator['role'],
                    'password' => Hash::make($operator['password']),
                    'status' => User::STATUS_APPROVED,
                    'approved_at' => now(),
                ],
            );
        }
    }
}
