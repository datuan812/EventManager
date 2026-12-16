<?php

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

test('user creation accepts six character passwords and rejects shorter passwords', function (string $flow, string $password, bool $valid) {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::where('code', 'ADMIN')->firstOrFail());
    $account = ['name' => 'New User', 'username' => 'newuser', 'email' => 'new@example.com', 'password' => $password];
    $employeeData = ['code' => 'EMP001', 'name' => 'Employee', 'employee_type' => 'FULL_TIME', 'started_at' => '2025-01-01'];

    if ($flow === 'managed') {
        $url = route('management.users.store');
        $payload = $account;
    } elseif ($flow === 'employee') {
        $employee = Employee::create($employeeData);
        $url = route('management.employees.user.store', $employee);
        $payload = $account;
    } else {
        $url = route('management.employees.store-with-user');
        $payload = [...$employeeData, 'account' => $account];
    }

    $response = $this->actingAs($admin)->postJson($url, $payload);

    if ($valid) {
        $response->assertCreated();
        $user = User::where('email', 'new@example.com')->firstOrFail();
        expect(Hash::check($password, $user->password))->toBeTrue();
    } else {
        $response->assertUnprocessable()->assertJsonValidationErrors($flow === 'combined' ? 'account.password' : 'password');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }
})->with(['managed', 'employee', 'combined'])->with([
    'six characters' => ['123456', true],
    'five characters' => ['12345', false],
]);
