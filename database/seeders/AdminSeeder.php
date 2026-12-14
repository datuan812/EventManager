<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        DB::transaction(function (): void {
            if (User::where('email', 'admin@gmail.com')->orWhere('username', 'admin')->exists()) {
                return;
            }
            $user = User::create([
                'name' => 'Admin', 'username' => 'admin', 'email' => 'admin@gmail.com',
                'password' => Hash::make('123456'), 'status' => 'ACTIVE',
            ]);
            $user->roles()->attach(Role::where('code', 'ADMIN')->firstOrFail());
        });
    }
}
