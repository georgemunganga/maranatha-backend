<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        AdminUser::query()->updateOrCreate(
            ['email' => 'admin@maranathagi.org'],
            [
                'name' => 'MGI Admin',
                'password' => 'Mgi@121226',
                'role' => 'admin',
            ],
        );
    }
}
