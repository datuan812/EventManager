<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['ADMIN' => 'Quản trị viên', 'MANAGER' => 'Quản lý', 'EMPLOYEE' => 'Nhân viên', 'HR' => 'Nhân sự', 'ACCOUNTANT' => 'Kế toán'] as $code => $name) {
            Role::firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
