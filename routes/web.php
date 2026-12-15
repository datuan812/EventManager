<?php

use App\Http\Controllers\CustomerContactController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EventAssignmentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventScheduleController;
use App\Http\Controllers\EventTaskController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VenueController;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Event;
use App\Models\Position;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');

Route::get('dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('workspace/assignments', function (Request $request) {
        abort_unless(! empty($request->user()->effectivePermissions()['event-assignments.view']), 403);

        return Inertia::render('work/Assignments');
    })->name('workspace.assignments');
    Route::get('workspace/tasks', function (Request $request) {
        abort_unless(! empty($request->user()->effectivePermissions()['event-tasks.view']), 403);

        return Inertia::render('work/Tasks', ['personal' => false]);
    })->name('workspace.tasks');
    Route::get('workspace/my-tasks', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('my-tasks.view', 'SELF'), 403);

        return Inertia::render('work/Tasks', ['personal' => true]);
    })->name('workspace.my-tasks');
    Route::get('workspace/my-schedule', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('my-schedule.view', 'SELF'), 403);

        return Inertia::render('work/MySchedule');
    })->name('workspace.my-schedule');
    Route::get('management/assignments', [EventAssignmentController::class, 'index'])->name('management.assignments.index');
    Route::post('management/events/{event}/assignments', [EventAssignmentController::class, 'store'])->name('management.events.assignments.store');
    Route::post('management/events/{event}/assignments/existing', [EventAssignmentController::class, 'existing'])->name('management.events.assignments.existing');
    Route::put('management/events/{event}/assignments/{assignment}', [EventAssignmentController::class, 'update'])->name('management.events.assignments.update');
    Route::put('management/events/{event}/assignments/{assignment}/schedules/{scheduleAssignment}', [EventAssignmentController::class, 'updateSchedule'])->name('management.events.assignments.schedules.update');
    Route::patch('management/events/{event}/assignments/{assignment}/schedules/{scheduleAssignment}/cancel', [EventAssignmentController::class, 'cancelSchedule'])->name('management.events.assignments.schedules.cancel');
    Route::get('management/events/{event}/assignments/{assignment}/activity', [EventAssignmentController::class, 'activity'])->name('management.events.assignments.activity');
    Route::patch('management/events/{event}/assignments/{assignment}/cancel', [EventAssignmentController::class, 'cancel'])->name('management.events.assignments.cancel');
    Route::get('management/tasks', [EventTaskController::class, 'index'])->name('management.tasks.index');
    Route::post('management/events/{event}/tasks', [EventTaskController::class, 'store'])->name('management.events.tasks.store');
    Route::get('management/events/{event}/tasks/{task}', [EventTaskController::class, 'show'])->name('management.events.tasks.show');
    Route::get('management/events/{event}/tasks/{task}/activity', [EventTaskController::class, 'activity'])->name('management.events.tasks.activity');
    Route::put('management/events/{event}/tasks/{task}', [EventTaskController::class, 'update'])->name('management.events.tasks.update');
    Route::patch('management/events/{event}/tasks/{task}/status', [EventTaskController::class, 'status'])->name('management.events.tasks.status');
    Route::get('management/my-tasks', [EventTaskController::class, 'mine'])->name('management.my-tasks.index');
    Route::get('management/my-schedule', [EventAssignmentController::class, 'mine'])->name('management.my-schedule.index');
    Route::patch('management/my-tasks/{task}/status', [EventTaskController::class, 'myStatus'])->name('management.my-tasks.status');
    Route::get('workspace/events', function () {
        Gate::authorize('viewAny', Event::class);

        return Inertia::render('events/Index');
    })->name('workspace.events');
    Route::get('workspace/event-calendar', function () {
        Gate::authorize('viewAny', Event::class);

        return Inertia::render('events/Calendar');
    })->name('workspace.event-calendar');
    Route::get('workspace/events/create', function () {
        Gate::authorize('create', Event::class);

        return Inertia::render('events/Form', ['eventId' => null]);
    })->name('workspace.events.create');
    Route::get('workspace/events/{event}/edit', function (Event $event) {
        Gate::authorize('update', $event);

        return Inertia::render('events/Form', ['eventId' => $event->id]);
    })->name('workspace.events.edit');
    Route::get('workspace/events/{event}', function (Event $event) {
        Gate::authorize('view', $event);

        return Inertia::render('events/Show', ['eventId' => $event->id]);
    })->name('workspace.events.show');
    Route::get('management/events', [EventController::class, 'index'])->name('management.events.index');
    Route::get('management/event-calendar', [EventController::class, 'calendar'])->name('management.event-calendar');
    Route::post('management/event-conflicts', [EventController::class, 'conflicts'])->name('management.event-conflicts');
    Route::post('management/events', [EventController::class, 'store'])->name('management.events.store');
    Route::get('management/events/{event}', [EventController::class, 'show'])->name('management.events.show');
    Route::put('management/events/{event}', [EventController::class, 'update'])->name('management.events.update');
    Route::post('management/events/{event}/conflicts', [EventController::class, 'conflicts'])->name('management.events.conflicts');
    Route::patch('management/events/{event}/status', [EventController::class, 'status'])->name('management.events.status');
    Route::put('management/events/{event}/locations', [EventController::class, 'locations'])->name('management.events.locations');
    Route::put('management/events/{event}/managers', [EventController::class, 'managers'])->name('management.events.managers');
    Route::get('management/events/{event}/activity', [EventController::class, 'activity'])->name('management.events.activity');
    Route::get('management/events/{event}/work-summary', [EventController::class, 'workSummary'])->name('management.events.work-summary');
    Route::get('management/events/{event}/status-history', [EventController::class, 'statusHistory'])->name('management.events.status-history');
    Route::get('management/events/{event}/schedules', [EventScheduleController::class, 'index'])->name('management.events.schedules.index');
    Route::post('management/events/{event}/schedule-conflicts', [EventScheduleController::class, 'conflicts'])->name('management.events.schedule-conflicts');
    Route::post('management/events/{event}/schedules', [EventScheduleController::class, 'store'])->name('management.events.schedules.store');
    Route::put('management/events/{event}/schedules/{schedule}', [EventScheduleController::class, 'update'])->name('management.events.schedules.update');
    Route::patch('management/events/{event}/schedules/{schedule}/cancel', [EventScheduleController::class, 'cancel'])->name('management.events.schedules.cancel');
    Route::get('workspace/venues', function () {
        Gate::authorize('viewAny', Venue::class);

        return Inertia::render('venues/Index');
    })->name('workspace.venues');
    Route::get('management/venues', [VenueController::class, 'index'])->name('management.venues.index');
    Route::post('management/venues', [VenueController::class, 'store'])->name('management.venues.store');
    Route::get('management/venues/{venue}', [VenueController::class, 'show'])->name('management.venues.show');
    Route::put('management/venues/{venue}', [VenueController::class, 'update'])->name('management.venues.update');
    Route::patch('management/venues/{venue}/status', [VenueController::class, 'status'])->name('management.venues.status');
    Route::get('workspace/departments', function () {
        Gate::authorize('viewAny', Department::class);

        return Inertia::render('personnel/Directory', ['kind' => 'departments']);
    })->name('workspace.departments');
    Route::get('workspace/employees', function () {
        Gate::authorize('viewAny', Employee::class);

        return Inertia::render('employees/Index');
    })->name('workspace.employees');
    Route::get('workspace/employees/create', function () {
        Gate::authorize('create', Employee::class);

        return Inertia::render('employees/Form', ['employeeId' => null]);
    })->name('workspace.employees.create');
    Route::get('workspace/employees/{employee}/edit', function (Employee $employee) {
        Gate::authorize('update', $employee);

        return Inertia::render('employees/Form', ['employeeId' => $employee->id]);
    })->name('workspace.employees.edit');
    Route::get('workspace/employees/{employee}', function (Employee $employee) {
        Gate::authorize('view', $employee);

        return Inertia::render('employees/Show', ['employeeId' => $employee->id]);
    })->name('workspace.employees.show');
    Route::get('workspace/positions', function () {
        Gate::authorize('viewAny', Position::class);

        return Inertia::render('personnel/Directory', ['kind' => 'positions']);
    })->name('workspace.positions');
    Route::get('workspace/customers', function () {
        Gate::authorize('viewAny', Customer::class);

        return Inertia::render('customers/Index');
    })->name('workspace.customers');
    Route::get('workspace/departments/{department}', function (Department $department) {
        Gate::authorize('view', $department);

        return Inertia::render('personnel/Show', ['kind' => 'departments', 'itemId' => $department->id]);
    })->name('workspace.departments.show');
    Route::get('workspace/positions/{position}', function (Position $position) {
        Gate::authorize('view', $position);

        return Inertia::render('personnel/Show', ['kind' => 'positions', 'itemId' => $position->id]);
    })->name('workspace.positions.show');
    Route::get('workspace/customers/create', function () {
        Gate::authorize('create', Customer::class);

        return Inertia::render('customers/Form', ['customerId' => null]);
    })->name('workspace.customers.create');
    Route::get('workspace/customers/{customer}/edit', function (Customer $customer) {
        Gate::authorize('update', $customer);

        return Inertia::render('customers/Form', ['customerId' => $customer->id]);
    })->name('workspace.customers.edit');
    Route::get('workspace/customers/{customer}', function (Customer $customer) {
        Gate::authorize('view', $customer);

        return Inertia::render('customers/Show', ['customerId' => $customer->id]);
    })->name('workspace.customers.show');
    Route::get('management/departments', [DepartmentController::class, 'index'])->name('management.departments.index');
    Route::get('management/employees', [EmployeeController::class, 'index'])->name('management.employees.index');
    Route::post('management/employees', [EmployeeController::class, 'store'])->name('management.employees.store');
    Route::post('management/employees/with-user', [EmployeeController::class, 'storeWithUser'])->name('management.employees.store-with-user');
    Route::post('management/employees/with-existing-user', [EmployeeController::class, 'storeWithExistingUser'])->name('management.employees.store-with-existing-user');
    Route::get('management/employee-accounts', [EmployeeController::class, 'availableUsers'])->name('management.employee-accounts.index');
    Route::get('management/employees/{employee}', [EmployeeController::class, 'show'])->name('management.employees.show');
    Route::put('management/employees/{employee}', [EmployeeController::class, 'update'])->name('management.employees.update');
    Route::patch('management/employees/{employee}/status', [EmployeeController::class, 'status'])->name('management.employees.status');
    Route::put('management/employees/{employee}/user', [EmployeeController::class, 'linkUser'])->name('management.employees.user');
    Route::post('management/employees/{employee}/user', [EmployeeController::class, 'createUser'])->name('management.employees.user.store');
    Route::get('management/employees/{employee}/activity', [EmployeeController::class, 'activity'])->name('management.employees.activity');
    Route::post('management/employees/{employee}/avatar', [EmployeeController::class, 'uploadAvatar'])->name('management.employees.avatar.upload');
    Route::get('management/employees/{employee}/avatar', [EmployeeController::class, 'avatar'])->name('management.employees.avatar');
    Route::post('management/departments', [DepartmentController::class, 'store'])->name('management.departments.store');
    Route::get('management/departments/{department}', [DepartmentController::class, 'show'])->name('management.departments.show');
    Route::put('management/departments/{department}', [DepartmentController::class, 'update'])->name('management.departments.update');
    Route::patch('management/departments/{department}/status', [DepartmentController::class, 'status'])->name('management.departments.status');
    Route::get('management/positions', [PositionController::class, 'index'])->name('management.positions.index');
    Route::post('management/positions', [PositionController::class, 'store'])->name('management.positions.store');
    Route::get('management/positions/{position}', [PositionController::class, 'show'])->name('management.positions.show');
    Route::put('management/positions/{position}', [PositionController::class, 'update'])->name('management.positions.update');
    Route::patch('management/positions/{position}/status', [PositionController::class, 'status'])->name('management.positions.status');
    Route::get('management/customers', [CustomerController::class, 'index'])->name('management.customers.index');
    Route::post('management/customers', [CustomerController::class, 'store'])->name('management.customers.store');
    Route::get('management/customers/{customer}', [CustomerController::class, 'show'])->name('management.customers.show');
    Route::put('management/customers/{customer}', [CustomerController::class, 'update'])->name('management.customers.update');
    Route::patch('management/customers/{customer}/status', [CustomerController::class, 'status'])->name('management.customers.status');
    Route::get('management/customers/{customer}/contacts', [CustomerContactController::class, 'index'])->name('management.customers.contacts.index');
    Route::post('management/customers/{customer}/contacts', [CustomerContactController::class, 'store'])->name('management.customers.contacts.store');
    Route::put('management/customers/{customer}/contacts/{contact}', [CustomerContactController::class, 'update'])->name('management.customers.contacts.update');
    Route::get('workspace/users', function () {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('management/Users');
    })->name('workspace.users');
    Route::get('workspace/access', function (Request $request) {
        abort_unless($request->user()->hasPermissionScope('roles.view', 'ALL'), 403);

        return Inertia::render('management/Access');
    })->name('workspace.access');
    Route::get('management/users', [UserManagementController::class, 'index'])->name('management.users.index');
    Route::post('management/users', [UserManagementController::class, 'store'])->name('management.users.store');
    Route::get('management/users/{user}', [UserManagementController::class, 'show'])->name('management.users.show');
    Route::put('management/users/{user}', [UserManagementController::class, 'update'])->name('management.users.update');
    Route::patch('management/users/{user}/status', [UserManagementController::class, 'status'])->name('management.users.status');
    Route::put('management/users/{user}/roles', [UserManagementController::class, 'roles'])->name('management.users.roles');
    Route::put('management/users/{user}/password', [UserManagementController::class, 'password'])->name('management.users.password');
    Route::get('management/roles', [RoleManagementController::class, 'index'])->name('management.roles.index');
    Route::post('management/roles', [RoleManagementController::class, 'store'])->name('management.roles.store');
    Route::put('management/roles/{role}', [RoleManagementController::class, 'update'])->name('management.roles.update');
    Route::put('management/roles/{role}/permissions', [RoleManagementController::class, 'assignPermissions'])->name('management.roles.permissions');
    Route::get('management/permissions', [RoleManagementController::class, 'permissions'])->name('management.permissions.index');
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
