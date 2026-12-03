<?php

use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Task;
use App\Models\User;

/**
 * @return array{manager: User, firstEmployee: User, secondEmployee: User, project: Project, stage: ProjectStage}
 */
function createProjectMemberRemovalContext(): array
{
    $manager = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'project_manager',
        'status' => 'active',
        'must_change_password' => false,
    ]);
    $firstEmployee = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'employee',
        'status' => 'active',
        'must_change_password' => false,
    ]);
    $secondEmployee = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'employee',
        'status' => 'active',
        'must_change_password' => false,
    ]);
    $project = Project::create([
        'created_by' => $manager->id,
        'name' => 'Member removal project',
        'status' => 'active',
    ]);
    $stage = ProjectStage::create([
        'project_id' => $project->id,
        'name' => 'Development',
        'position' => 1,
    ]);
    $project->members()->attach([$firstEmployee->id, $secondEmployee->id]);

    return compact('manager', 'firstEmployee', 'secondEmployee', 'project', 'stage');
}

/**
 * @param  array<int, int>  $assigneeIds
 */
function createMemberRemovalTask(
    Project $project,
    ProjectStage $stage,
    User $manager,
    string $title,
    string $status,
    array $assigneeIds
): Task {
    $task = $project->tasks()->create([
        'project_stage_id' => $stage->id,
        'created_by' => $manager->id,
        'title' => $title,
        'status' => $status,
    ]);
    $task->assignees()->attach($assigneeIds);

    return $task;
}

it('keeps a shared active task assigned to its remaining project members', function () {
    [
        'manager' => $manager,
        'firstEmployee' => $firstEmployee,
        'secondEmployee' => $secondEmployee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectMemberRemovalContext();
    $task = createMemberRemovalTask(
        $project,
        $stage,
        $manager,
        'Shared task',
        'in_progress',
        [$firstEmployee->id, $secondEmployee->id]
    );

    $this->actingAs($manager)
        ->get(route('project-manager.projects.members.edit', $project))
        ->assertOk()
        ->assertSee('Anggota '.$project->name)
        ->assertSee('Cari nama, email, atau departemen...')
        ->assertSee('Shared task');

    $this->actingAs($manager)
        ->put(route('project-manager.projects.members.update', $project), [
            'members' => [$secondEmployee->id],
        ])
        ->assertRedirect(route('project-manager.projects.show', $project));

    expect($project->members()->pluck('users.id')->map(fn ($id) => (int) $id)->all())
        ->toBe([$secondEmployee->id])
        ->and($task->fresh()->assignees->modelKeys())
        ->toBe([$secondEmployee->id])
        ->and($task->fresh()->status)
        ->toBe('in_progress');
});

it('requires explicit cancellation when a removed member is the only assignee', function () {
    [
        'manager' => $manager,
        'firstEmployee' => $firstEmployee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectMemberRemovalContext();
    $task = createMemberRemovalTask(
        $project,
        $stage,
        $manager,
        'Solo task',
        'in_progress',
        [$firstEmployee->id]
    );

    $this->actingAs($manager)
        ->put(route('project-manager.projects.members.update', $project), [
            'members' => [],
        ])
        ->assertSessionHasErrors('cancel_tasks');

    expect($project->members()->whereKey($firstEmployee->id)->exists())->toBeTrue()
        ->and($task->fresh()->status)->toBe('in_progress')
        ->and($task->fresh()->assignees->modelKeys())->toBe([$firstEmployee->id]);
});

it('cancels a solo task with its assignment retained and prevents further employee input', function () {
    [
        'manager' => $manager,
        'firstEmployee' => $firstEmployee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectMemberRemovalContext();
    $task = createMemberRemovalTask(
        $project,
        $stage,
        $manager,
        'Solo task to cancel',
        'in_progress',
        [$firstEmployee->id]
    );
    $task->subtasks()->create([
        'created_by' => $firstEmployee->id,
        'title' => 'Existing subtask',
    ]);

    $this->actingAs($manager)
        ->put(route('project-manager.projects.members.update', $project), [
            'members' => [],
            'cancel_tasks' => [$task->id],
        ])
        ->assertRedirect(route('project-manager.projects.show', $project));

    expect($project->members()->whereKey($firstEmployee->id)->exists())->toBeFalse()
        ->and($task->fresh()->status)->toBe('cancelled')
        ->and($task->fresh()->cancelled_by)->toBe($manager->id)
        ->and($task->fresh()->assignees->modelKeys())->toBe([$firstEmployee->id])
        ->and($task->fresh()->subtasks)->toHaveCount(1);

    $this->actingAs($firstEmployee)
        ->get(route('employee.tasks.show', $task))
        ->assertOk()
        ->assertSee('Tugas ini sudah dibatalkan oleh PM.')
        ->assertDontSee('Buat Subtugas')
        ->assertDontSee('Simpan subtask');

    $this->actingAs($firstEmployee)
        ->post(route('employee.tasks.subtasks.store', $task), [
            'title' => 'Late subtask',
            'description' => 'Should not be saved',
        ])
        ->assertUnprocessable();

    expect($task->fresh()->subtasks)->toHaveCount(1);
});

it('keeps completed task assignments as historical records when removing a member', function () {
    [
        'manager' => $manager,
        'firstEmployee' => $firstEmployee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectMemberRemovalContext();
    $task = createMemberRemovalTask(
        $project,
        $stage,
        $manager,
        'Completed task',
        'completed',
        [$firstEmployee->id]
    );

    $this->actingAs($manager)
        ->put(route('project-manager.projects.members.update', $project), [
            'members' => [],
        ])
        ->assertRedirect(route('project-manager.projects.show', $project));

    expect($project->members()->whereKey($firstEmployee->id)->exists())->toBeFalse()
        ->and($task->fresh()->status)->toBe('completed')
        ->and($task->fresh()->assignees->modelKeys())->toBe([$firstEmployee->id]);
});
