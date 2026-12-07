<?php

use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\User;

/**
 * @return array{manager: User, employee: User, project: Project, stage: ProjectStage}
 */
function createDeadlineValidationContext(): array
{
    $manager = User::factory()->create([
        'role' => 'project_manager',
        'must_change_password' => false,
    ]);
    $employee = User::factory()->create([
        'role' => 'employee',
        'must_change_password' => false,
    ]);
    $project = Project::create([
        'created_by' => $manager->id,
        'name' => 'Deadline validation project',
        'status' => 'active',
        'start_date' => today()->addDays(10)->toDateString(),
        'deadline' => today()->addDays(30)->toDateString(),
    ]);
    $stage = ProjectStage::create([
        'project_id' => $project->id,
        'name' => 'Development',
        'position' => 1,
    ]);
    $project->members()->attach($employee->id);

    return compact('manager', 'employee', 'project', 'stage');
}

it('rejects project deadlines earlier than the start date on create and update', function () {
    $manager = User::factory()->create([
        'role' => 'project_manager',
        'must_change_password' => false,
    ]);
    $startDate = today()->addDays(10);
    $deadlineBeforeStart = $startDate->copy()->subDay()->toDateString();

    $this->actingAs($manager)
        ->get(route('project-manager.projects.create'))
        ->assertOk()
        ->assertSee(':min="startDate && startDate > today ? startDate : today"', false)
        ->assertSee('x-model="startDate"', false);

    $this->actingAs($manager)
        ->post(route('project-manager.projects.store'), [
            'name' => 'Invalid project dates',
            'start_date' => $startDate->toDateString(),
            'deadline' => $deadlineBeforeStart,
            'status' => 'draft',
            'workflow_type' => 'default',
        ])
        ->assertSessionHasErrors('deadline');

    expect(Project::query()->where('name', 'Invalid project dates')->exists())->toBeFalse();

    [
        'manager' => $manager,
        'project' => $project,
    ] = createDeadlineValidationContext();

    $this->actingAs($manager)
        ->get(route('project-manager.projects.edit', $project))
        ->assertOk();

    $this->actingAs($manager)
        ->put(route('project-manager.projects.update', $project), [
            'name' => $project->name,
            'start_date' => $project->start_date->toDateString(),
            'deadline' => $deadlineBeforeStart,
            'status' => $project->status,
        ])
        ->assertSessionHasErrors('deadline');

    expect($project->fresh()->deadline->toDateString())->toBe(today()->addDays(30)->toDateString());
});

it('rejects task deadlines earlier than the project start date on create and update', function () {
    [
        'manager' => $manager,
        'employee' => $employee,
        'project' => $project,
        'stage' => $stage,
    ] = createDeadlineValidationContext();
    $deadlineBeforeStart = $project->start_date->copy()->subDay()->toDateString();

    $this->actingAs($manager)
        ->get(route('project-manager.projects.tasks.create', $project))
        ->assertOk()
        ->assertSee('min="'.$project->start_date->format('Y-m-d').'"', false);

    $this->actingAs($manager)
        ->post(route('project-manager.projects.tasks.store', $project), [
            'title' => 'Invalid task dates',
            'project_stage_id' => $stage->id,
            'assignees' => [$employee->id],
            'deadline' => $deadlineBeforeStart,
        ])
        ->assertSessionHasErrors('deadline');

    expect($project->tasks()->where('title', 'Invalid task dates')->exists())->toBeFalse();

    $task = $project->tasks()->create([
        'project_stage_id' => $stage->id,
        'created_by' => $manager->id,
        'title' => 'Existing task',
        'status' => 'pending',
        'deadline' => $project->start_date->toDateString(),
    ]);
    $task->assignees()->attach($employee->id);

    $this->actingAs($manager)
        ->get(route('project-manager.projects.tasks.edit', [$project, $task]))
        ->assertOk();

    $this->actingAs($manager)
        ->put(route('project-manager.projects.tasks.update', [$project, $task]), [
            'title' => $task->title,
            'project_stage_id' => $stage->id,
            'assignees' => [$employee->id],
            'deadline' => $deadlineBeforeStart,
        ])
        ->assertSessionHasErrors('deadline');

    expect($task->fresh()->deadline->toDateString())->toBe($project->start_date->toDateString());
});

it('rejects newly set project and task deadlines before today but preserves unchanged overdue dates', function () {
    $manager = User::factory()->create([
        'role' => 'project_manager',
        'must_change_password' => false,
    ]);
    $employee = User::factory()->create([
        'role' => 'employee',
        'must_change_password' => false,
    ]);
    $pastStartDate = today()->subDays(10)->toDateString();
    $overdueDeadline = today()->subDay()->toDateString();
    $earlierDeadline = today()->subDays(2)->toDateString();

    $this->actingAs($manager)
        ->post(route('project-manager.projects.store'), [
            'name' => 'Past deadline project',
            'start_date' => $pastStartDate,
            'deadline' => $overdueDeadline,
            'status' => 'draft',
            'workflow_type' => 'default',
        ])
        ->assertSessionHasErrors('deadline');

    $project = Project::create([
        'created_by' => $manager->id,
        'name' => 'Existing overdue project',
        'status' => 'active',
        'start_date' => $pastStartDate,
        'deadline' => $overdueDeadline,
    ]);
    $stage = ProjectStage::create([
        'project_id' => $project->id,
        'name' => 'Development',
        'position' => 1,
    ]);
    $project->members()->attach($employee->id);

    $this->actingAs($manager)
        ->get(route('project-manager.projects.edit', $project))
        ->assertOk();

    $this->actingAs($manager)
        ->put(route('project-manager.projects.update', $project), [
            'name' => 'Updated overdue project',
            'start_date' => $pastStartDate,
            'deadline' => $overdueDeadline,
            'status' => 'active',
        ])
        ->assertRedirect(route('project-manager.projects.show', $project));

    $this->put(route('project-manager.projects.update', $project), [
        'name' => 'Updated overdue project',
        'start_date' => $pastStartDate,
        'deadline' => $earlierDeadline,
        'status' => 'active',
    ])->assertSessionHasErrors('deadline');

    expect($project->fresh()->deadline->toDateString())->toBe($overdueDeadline);

    $this->post(route('project-manager.projects.tasks.store', $project), [
        'title' => 'Past deadline task',
        'project_stage_id' => $stage->id,
        'assignees' => [$employee->id],
        'deadline' => $overdueDeadline,
    ])->assertSessionHasErrors('deadline');

    $task = $project->tasks()->create([
        'project_stage_id' => $stage->id,
        'created_by' => $manager->id,
        'title' => 'Existing overdue task',
        'status' => 'pending',
        'deadline' => $overdueDeadline,
    ]);
    $task->assignees()->attach($employee->id);

    $this->actingAs($manager)
        ->get(route('project-manager.projects.tasks.edit', [$project, $task]))
        ->assertOk();

    $this->put(route('project-manager.projects.tasks.update', [$project, $task]), [
        'title' => 'Edited overdue task',
        'project_stage_id' => $stage->id,
        'assignees' => [$employee->id],
        'deadline' => $overdueDeadline,
    ])->assertRedirect(route('project-manager.projects.tasks.show', [$project, $task]));

    $this->put(route('project-manager.projects.tasks.update', [$project, $task]), [
        'title' => 'Edited overdue task',
        'project_stage_id' => $stage->id,
        'assignees' => [$employee->id],
        'deadline' => $earlierDeadline,
    ])->assertSessionHasErrors('deadline');

    expect($task->fresh()->deadline->toDateString())->toBe($overdueDeadline);
});
