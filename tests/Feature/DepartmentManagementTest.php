<?php

use App\Models\Department;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\User;

it('allows administrators to manage departments without deleting departments assigned to users', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'must_change_password' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertSee('Kelola Departemen');

    $this->post(route('admin.departments.store'), ['name' => 'IT'])
        ->assertRedirect(route('admin.departments.index'));

    $department = Department::query()->where('name', 'IT')->firstOrFail();

    $this->patch(route('admin.departments.update', $department), ['name' => 'Technology'])
        ->assertRedirect(route('admin.departments.index'));

    expect($department->fresh()->name)->toBe('Technology');

    $employee = User::factory()->create([
        'role' => 'employee',
        'department_id' => $department->id,
    ]);

    $this->delete(route('admin.departments.destroy', $department))
        ->assertRedirect(route('admin.departments.index'))
        ->assertSessionHas('error');

    expect($department->fresh())->not->toBeNull()
        ->and($employee->fresh()->department_id)->toBe($department->id);

    $unusedDepartment = Department::create(['name' => 'Finance']);
    $this->delete(route('admin.departments.destroy', $unusedDepartment))
        ->assertRedirect(route('admin.departments.index'));

    expect(Department::find($unusedDepartment->id))->toBeNull();
});

it('uses departments when creating an account', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'must_change_password' => false,
    ]);
    $department = Department::create(['name' => 'IT']);

    $this->actingAs($admin)
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('name="department_id"', false)
        ->assertSee('IT');

    $this->post(route('admin.users.store'), [
        'name' => 'New Project Manager',
        'username' => 'new.pm',
        'role' => 'project_manager',
        'department_id' => $department->id,
    ])->assertRedirect();

    $user = User::query()->where('username', 'new.pm')->firstOrFail();

    expect($user->department_id)->toBe($department->id)
        ->and($user->department->name)->toBe('IT');
});

it('limits project and task assignments to the project manager department', function () {
    $itDepartment = Department::create(['name' => 'IT']);
    $hrDepartment = Department::create(['name' => 'HR']);
    $manager = User::factory()->create([
        'role' => 'project_manager',
        'status' => 'active',
        'department_id' => $itDepartment->id,
        'must_change_password' => false,
    ]);
    $itEmployee = User::factory()->create([
        'role' => 'employee',
        'status' => 'active',
        'department_id' => $itDepartment->id,
        'must_change_password' => false,
    ]);
    $hrEmployee = User::factory()->create([
        'role' => 'employee',
        'status' => 'active',
        'department_id' => $hrDepartment->id,
        'must_change_password' => false,
    ]);
    $project = Project::create([
        'created_by' => $manager->id,
        'name' => 'IT Project',
        'status' => 'active',
    ]);
    $stage = ProjectStage::create([
        'project_id' => $project->id,
        'name' => 'Development',
        'position' => 1,
    ]);

    $this->actingAs($manager)
        ->get(route('project-manager.projects.members.edit', $project))
        ->assertOk()
        ->assertSee($itEmployee->name)
        ->assertDontSee($hrEmployee->name);

    $this->put(route('project-manager.projects.members.update', $project), [
        'members' => [$itEmployee->id],
    ])->assertRedirect(route('project-manager.projects.show', $project));

    $this->actingAs($manager)
        ->get(route('project-manager.projects.tasks.create', $project))
        ->assertOk()
        ->assertSee($itEmployee->name)
        ->assertDontSee($hrEmployee->name);

    $this->put(route('project-manager.projects.members.update', $project), [
        'members' => [$hrEmployee->id],
    ])->assertSessionHasErrors('members.0');

    expect($project->members()->pluck('users.id')->all())->toBe([$itEmployee->id]);

    $project->members()->attach($hrEmployee->id);

    $this->post(route('project-manager.projects.tasks.store', $project), [
        'title' => 'Same-department task',
        'project_stage_id' => $stage->id,
        'assignees' => [$itEmployee->id],
    ])->assertRedirect();

    $this->post(route('project-manager.projects.tasks.store', $project), [
        'title' => 'Cross-department task',
        'project_stage_id' => $stage->id,
        'assignees' => [$hrEmployee->id],
    ])->assertSessionHasErrors('assignees.0');

    expect($project->tasks()->where('title', 'Cross-department task')->exists())->toBeFalse()
        ->and($project->tasks()->where('title', 'Same-department task')->exists())->toBeTrue();
});
