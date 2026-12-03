<?php

use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\RevisionItem;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array{manager: User, employee: User, project: Project, stage: ProjectStage}
 */
function createProjectCancellationContext(): array
{
    $manager = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'project_manager',
        'status' => 'active',
        'must_change_password' => false,
    ]);
    $employee = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'employee',
        'status' => 'active',
        'must_change_password' => false,
    ]);
    $project = Project::create([
        'created_by' => $manager->id,
        'name' => 'Cancellation test project',
        'status' => 'active',
    ]);
    $stage = ProjectStage::create([
        'project_id' => $project->id,
        'name' => 'Development',
        'position' => 1,
    ]);
    $project->update(['current_stage_id' => $stage->id]);
    $project->members()->attach($employee->id);

    return compact('manager', 'employee', 'project', 'stage');
}

function createProjectCancellationTask(
    Project $project,
    ProjectStage $stage,
    User $manager,
    User $employee,
    string $title,
    string $status,
    array $attributes = []
): Task {
    $task = Task::create([
        'project_id' => $project->id,
        'project_stage_id' => $stage->id,
        'created_by' => $manager->id,
        'title' => $title,
        'status' => $status,
        ...$attributes,
    ]);
    $task->assignees()->attach($employee->id);

    return $task;
}

it('cancels active and waiting review tasks when cancelling a project while keeping completed tasks intact', function () {
    [
        'manager' => $manager,
        'employee' => $employee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectCancellationContext();

    $otherCanceller = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'project_manager',
        'status' => 'active',
        'must_change_password' => false,
    ]);
    $previousCancelledAt = now()->subDays(2)->startOfSecond();

    $pendingTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'Pending task', 'pending');
    $inProgressTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'In progress task', 'in_progress');
    $waitingReviewTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'Waiting review task', 'waiting_review', ['review_cycle' => 1]);
    $revisionTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'Revision task', 'revision', ['review_cycle' => 1]);
    $completedTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'Completed task', 'completed');
    $alreadyCancelledTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'Already cancelled task', 'cancelled', [
        'cancelled_by' => $otherCanceller->id,
        'cancelled_at' => $previousCancelledAt,
    ]);

    $this->actingAs($manager)
        ->put(route('project-manager.projects.update', $project), [
            'name' => $project->name,
            'description' => $project->description,
            'status' => 'cancelled',
        ])
        ->assertRedirect(route('project-manager.projects.show', $project));

    expect($project->fresh()->status)->toBe('cancelled');

    foreach ([$pendingTask, $inProgressTask, $waitingReviewTask, $revisionTask] as $cancelledTask) {
        $freshTask = $cancelledTask->fresh();

        expect($freshTask->status)->toBe('cancelled')
            ->and($freshTask->cancelled_by)->toBe($manager->id)
            ->and($freshTask->cancelled_at)->not->toBeNull();
    }

    expect($completedTask->fresh()->status)->toBe('completed')
        ->and($completedTask->fresh()->cancelled_by)->toBeNull()
        ->and($completedTask->fresh()->cancelled_at)->toBeNull()
        ->and($alreadyCancelledTask->fresh()->status)->toBe('cancelled')
        ->and($alreadyCancelledTask->fresh()->cancelled_by)->toBe($otherCanceller->id)
        ->and($alreadyCancelledTask->fresh()->cancelled_at?->equalTo($previousCancelledAt))->toBeTrue();
});

it('prevents employees from working on or adding subtasks to a cancelled task even when the project is active', function () {
    Storage::fake('local');
    [
        'manager' => $manager,
        'employee' => $employee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectCancellationContext();

    $task = createProjectCancellationTask(
        $project,
        $stage,
        $manager,
        $employee,
        'Individually cancelled task',
        'cancelled',
        [
            'review_cycle' => 1,
            'cancelled_by' => $manager->id,
            'cancelled_at' => now(),
        ]
    );
    $subtask = $task->subtasks()->create([
        'created_by' => $employee->id,
        'title' => 'Existing subtask',
        'status' => 'pending',
    ]);
    $attachmentPath = 'subtask-attachments/proof.pdf';
    Storage::disk('local')->put($attachmentPath, 'Proof content');
    $attachment = $subtask->attachments()->create([
        'uploaded_by' => $employee->id,
        'original_name' => 'proof.pdf',
        'file_path' => $attachmentPath,
        'mime_type' => 'application/pdf',
        'file_size' => 13,
    ]);
    $revisionItem = RevisionItem::create([
        'task_id' => $task->id,
        'cycle' => 1,
        'created_by' => $manager->id,
        'note' => 'Fix layout',
        'status' => 'open',
    ]);

    $this->actingAs($employee)
        ->get(route('employee.tasks.show', $task))
        ->assertOk()
        ->assertSee('Tugas ini sudah dibatalkan oleh PM.')
        ->assertSee('Tugas ini sudah dibatalkan.')
        ->assertDontSee('Mulai Mengerjakan')
        ->assertDontSee('Ajukan untuk Peninjauan')
        ->assertDontSee('Buat Subtugas')
        ->assertDontSee('Edit judul atau deskripsi')
        ->assertDontSee('Laporkan Penyelesaian')
        ->assertDontSee('Laporkan penyelesaian');

    $this->actingAs($employee)
        ->post(route('employee.tasks.start', $task))
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $task))
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->post(route('employee.tasks.subtasks.store', $task), [
            'title' => 'New subtask after cancel',
            'description' => 'Should be rejected',
        ])
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->patch(route('employee.tasks.subtasks.update', [$task, $subtask]), [
            'title' => 'Edited after cancel',
            'status' => 'completed',
            'completion_note' => 'Done late',
            'attachments' => [
                UploadedFile::fake()->create('late.pdf', 10, 'application/pdf'),
            ],
        ])
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->post(route('employee.tasks.subtasks.attachments.store', [$task, $subtask]), [
            'attachment' => UploadedFile::fake()->create('extra.pdf', 10, 'application/pdf'),
        ])
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->put(route('employee.tasks.subtasks.attachments.update', [$task, $subtask, $attachment]), [
            'attachment' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf'),
        ])
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->delete(route('employee.tasks.subtasks.attachments.destroy', [$task, $subtask, $attachment]))
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->patch(route('employee.tasks.revisions.update', [$task, $revisionItem]), [
            'completion_note' => 'Late revision fix',
            'attachments' => [
                UploadedFile::fake()->create('rev.pdf', 10, 'application/pdf'),
            ],
        ])
        ->assertUnprocessable();

    expect($task->fresh()->status)->toBe('cancelled')
        ->and($task->subtasks()->count())->toBe(1)
        ->and($subtask->fresh()->title)->toBe('Existing subtask')
        ->and($subtask->fresh()->status)->toBe('pending')
        ->and($subtask->attachments()->count())->toBe(1)
        ->and($revisionItem->fresh()->status)->toBe('open');
});

it('prevents employees from working on or adding subtasks to tasks cancelled by project cancellation', function () {
    [
        'manager' => $manager,
        'employee' => $employee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectCancellationContext();

    $inProgressTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'Work in progress', 'in_progress');
    $waitingReviewTask = createProjectCancellationTask($project, $stage, $manager, $employee, 'Waiting review', 'waiting_review', ['review_cycle' => 1]);
    $subtask = Subtask::create([
        'task_id' => $inProgressTask->id,
        'created_by' => $employee->id,
        'title' => 'Initial subtask',
        'status' => 'pending',
    ]);

    $this->actingAs($manager)
        ->put(route('project-manager.projects.update', $project), [
            'name' => $project->name,
            'description' => $project->description,
            'status' => 'cancelled',
        ])
        ->assertRedirect(route('project-manager.projects.show', $project));

    expect($inProgressTask->fresh()->status)->toBe('cancelled')
        ->and($waitingReviewTask->fresh()->status)->toBe('cancelled');

    $this->actingAs($employee)
        ->post(route('employee.tasks.subtasks.store', $inProgressTask), [
            'title' => 'Blocked subtask',
        ])
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->patch(route('employee.tasks.subtasks.update', [$inProgressTask, $subtask]), [
            'title' => 'Blocked edit',
        ])
        ->assertUnprocessable();

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $inProgressTask))
        ->assertUnprocessable();

    expect($inProgressTask->subtasks()->count())->toBe(1)
        ->and($subtask->fresh()->title)->toBe('Initial subtask');
});

it('shows the cancelled tasks count in the employee tasks summary', function () {
    [
        'manager' => $manager,
        'employee' => $employee,
        'project' => $project,
        'stage' => $stage,
    ] = createProjectCancellationContext();

    createProjectCancellationTask($project, $stage, $manager, $employee, 'Pending task', 'pending');
    createProjectCancellationTask($project, $stage, $manager, $employee, 'Completed task', 'completed');
    createProjectCancellationTask($project, $stage, $manager, $employee, 'First cancelled task', 'cancelled', [
        'cancelled_by' => $manager->id,
        'cancelled_at' => now(),
    ]);
    createProjectCancellationTask($project, $stage, $manager, $employee, 'Second cancelled task', 'cancelled', [
        'cancelled_by' => $manager->id,
        'cancelled_at' => now(),
    ]);

    $response = $this->actingAs($employee)
        ->get(route('employee.tasks.index'))
        ->assertOk()
        ->assertSee('Dibatalkan')
        ->assertSee('Tugas yang dibatalkan');

    $taskSummary = $response->viewData('taskSummary');

    expect($taskSummary)->toBe([
        'total' => 4,
        'pending' => 1,
        'in_progress' => 0,
        'revision' => 0,
        'completed' => 1,
        'cancelled' => 2,
    ]);
});

it('does not allow cancelling a project upon creation while keeping cancel available on edit', function () {
    [
        'manager' => $manager,
        'project' => $project,
    ] = createProjectCancellationContext();

    $this->actingAs($manager)
        ->get(route('project-manager.projects.create'))
        ->assertOk()
        ->assertSee('Draf')
        ->assertSee('Aktif')
        ->assertDontSee('value="cancelled"', false);

    $this->actingAs($manager)
        ->post(route('project-manager.projects.store'), [
            'name' => 'Cancelled on create',
            'status' => 'cancelled',
            'workflow_type' => 'default',
        ])
        ->assertSessionHasErrors('status');

    expect(Project::query()->where('name', 'Cancelled on create')->exists())->toBeFalse();

    $this->actingAs($manager)
        ->get(route('project-manager.projects.edit', $project))
        ->assertOk()
        ->assertSee('value="cancelled"', false)
        ->assertSee('Dibatalkan');
});
