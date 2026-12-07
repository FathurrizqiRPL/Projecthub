<?php

use App\Models\Department;
use App\Models\User;

test('administrator can filter users using a regular get form', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'must_change_password' => false,
    ]);
    $matchingUser = User::factory()->create([
        'name' => 'Matching Employee',
        'role' => 'employee',
        'status' => 'active',
    ]);
    User::factory()->create([
        'name' => 'Different Manager',
        'role' => 'project_manager',
        'status' => 'inactive',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', [
            'search' => 'Matching',
            'role' => 'employee',
            'status' => 'active',
        ]))
        ->assertOk()
        ->assertViewIs('admin.users.index')
        ->assertSee($matchingUser->name)
        ->assertDontSee('Different Manager');
});

test('administrator creates users without email and changed emails require verification', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'must_change_password' => false,
    ]);
    $department = Department::create(['name' => 'IT']);

    $this->actingAs($admin)
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('Akan diisi oleh pengguna saat pertama kali masuk.');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'New Project Manager',
            'username' => 'new.pm',
            'role' => 'project_manager',
            'department_id' => $department->id,
        ])
        ->assertRedirect();

    $createdUser = User::query()->where('username', 'new.pm')->firstOrFail();

    expect($createdUser->email)->toBeNull()
        ->and($createdUser->email_verified_at)->toBeNull();

    $createdUser->forceFill([
        'email' => 'old.pm@example.com',
        'email_verified_at' => now(),
    ])->save();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $createdUser), [
            'name' => $createdUser->name,
            'username' => $createdUser->username,
            'email' => 'updated.pm@example.com',
            'role' => 'project_manager',
            'department_id' => $department->id,
        ])
        ->assertRedirect(route('admin.users.show', $createdUser));

    expect($createdUser->fresh()->email)->toBe('updated.pm@example.com')
        ->and($createdUser->fresh()->email_verified_at)->toBeNull();
});

test('administrator can filter users by email verification status', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'must_change_password' => false,
    ]);
    $missingEmailUser = User::factory()->unverified()->create([
        'name' => 'Missing Email Employee',
        'email' => null,
    ]);
    User::factory()->unverified()->create([
        'name' => 'Pending Email Employee',
        'email' => 'pending@example.com',
    ]);
    User::factory()->create([
        'name' => 'Verified Email Employee',
        'email' => 'verified@example.com',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['email_status' => 'missing']))
        ->assertOk()
        ->assertSee($missingEmailUser->name)
        ->assertDontSee('Pending Email Employee')
        ->assertDontSee('Verified Email Employee');
});
