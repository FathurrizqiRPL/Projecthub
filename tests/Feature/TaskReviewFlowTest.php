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
 * @return array{manager: User, employee: User, project: Project, task: Task}
 */
function createTaskReviewContext(string $taskStatus = 'in_progress'): array
{
    $manager = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'project_manager',
        'must_change_password' => false,
    ]);
    $employee = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'employee',
        'must_change_password' => false,
    ]);
    $project = Project::create([
        'created_by' => $manager->id,
        'name' => 'Review project',
        'status' => 'active',
    ]);
    $stage = ProjectStage::create([
        'project_id' => $project->id,
        'name' => 'Development',
        'position' => 1,
    ]);
    $task = Task::create([
        'project_id' => $project->id,
        'project_stage_id' => $stage->id,
        'created_by' => $manager->id,
        'title' => 'Review task',
        'status' => $taskStatus,
    ]);
    $task->assignees()->attach($employee);

    return compact('manager', 'employee', 'project', 'task');
}

function addCompletedReviewSubtask(Task $task, User $employee): Subtask
{
    return $task->subtasks()->create([
        'created_by' => $employee->id,
        'completed_by' => $employee->id,
        'title' => 'Completed work',
        'status' => 'completed',
        'completed_at' => now(),
    ]);
}

it('requires at least one subtask and all subtasks completed before submitting', function () {
    ['employee' => $employee, 'task' => $task] = createTaskReviewContext();

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $task))
        ->assertUnprocessable();

    expect($task->fresh()->status)->toBe('in_progress');

    $task->subtasks()->create([
        'created_by' => $employee->id,
        'title' => 'Incomplete work',
    ]);

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $task))
        ->assertUnprocessable();

    expect($task->fresh()->status)->toBe('in_progress');
});

it('submits a task when every subtask is completed', function () {
    ['employee' => $employee, 'task' => $task] = createTaskReviewContext();
    addCompletedReviewSubtask($task, $employee);

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $task))
        ->assertRedirect(route('employee.tasks.show', $task));

    expect($task->fresh()->status)->toBe('waiting_review')
        ->and($task->fresh()->review_cycle)->toBe(1);
});

it('allows an assigned employee to start a pending task', function () {
    ['employee' => $employee, 'task' => $task] = createTaskReviewContext('pending');

    $this->actingAs($employee)
        ->post(route('employee.tasks.start', $task))
        ->assertRedirect(route('employee.tasks.show', $task));

    expect($task->fresh()->status)->toBe('in_progress');
});

it('lists manager tasks grouped by project with project search and a review filter', function () {
    [
        'manager' => $manager,
        'employee' => $employee,
        'project' => $reviewProject,
        'task' => $reviewTask,
    ] = createTaskReviewContext('waiting_review');

    $otherProject = Project::create([
        'created_by' => $manager->id,
        'name' => 'Other project',
        'status' => 'active',
    ]);
    $otherStage = ProjectStage::create([
        'project_id' => $otherProject->id,
        'name' => 'Planning',
        'position' => 1,
    ]);
    $otherTask = Task::create([
        'project_id' => $otherProject->id,
        'project_stage_id' => $otherStage->id,
        'created_by' => $manager->id,
        'title' => 'Regular task',
        'status' => 'pending',
    ]);
    $otherTask->assignees()->attach($employee);

    $taskListUrl = route('project-manager.tasks.index');

    $this->actingAs($manager)
        ->get($taskListUrl)
        ->assertOk()
        ->assertSee($reviewProject->name)
        ->assertSee($otherProject->name)
        ->assertSee($reviewTask->title)
        ->assertSee($otherTask->title)
        ->assertSee(
            route('project-manager.projects.tasks.index', $reviewProject),
            false
        )
        ->assertSee(
            route('project-manager.projects.tasks.show', [$reviewProject, $reviewTask]),
            false
        )
        ->assertSee('Detail tugas')
        ->assertSee('Lihat tugas proyek')
        ->assertDontSee(
            route('project-manager.projects.tasks.index', [
                'project' => $reviewProject,
                'stage' => $reviewTask->project_stage_id,
            ]),
            false
        );

    $this->actingAs($manager)
        ->get($taskListUrl.'?filter=review')
        ->assertOk()
        ->assertSee($reviewTask->title)
        ->assertDontSee($otherTask->title);

    $this->actingAs($manager)
        ->get($taskListUrl.'?search=Review')
        ->assertOk()
        ->assertSee($reviewProject->name)
        ->assertDontSee($otherProject->name);

    $anotherManagerProject = Project::create([
        'created_by' => User::factory()->create([
            'username' => fake()->unique()->userName(),
            'role' => 'project_manager',
            'must_change_password' => false,
        ])->id,
        'name' => 'Private project',
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->get($taskListUrl)
        ->assertDontSee($anotherManagerProject->name);
});

it('cancels unfinished tasks when closing a project while preserving completed and review tasks', function () {
    [
        'manager' => $manager,
        'project' => $project,
        'task' => $unfinishedTask,
    ] = createTaskReviewContext();
    $stage = $unfinishedTask->stage;
    $stage->update(['name' => 'Deployment']);
    $project->update(['current_stage_id' => $stage->id]);

    $completedTask = Task::create([
        'project_id' => $project->id,
        'project_stage_id' => $stage->id,
        'created_by' => $manager->id,
        'title' => 'Already completed',
        'status' => 'completed',
    ]);
    $reviewTask = Task::create([
        'project_id' => $project->id,
        'project_stage_id' => $stage->id,
        'created_by' => $manager->id,
        'title' => 'Still waiting for review',
        'status' => 'waiting_review',
    ]);

    $this->actingAs($manager)
        ->get(route('project-manager.projects.show', $project))
        ->assertOk()
        ->assertSee('Tinjau dan Selesaikan Proyek')
        ->assertSee($unfinishedTask->title)
        ->assertSee($reviewTask->title);

    $this->actingAs($manager)
        ->post(route('project-manager.projects.progress.complete', $project), [
            'incomplete_task_ids' => [$unfinishedTask->id, $reviewTask->id],
            'confirm_incomplete_tasks' => '1',
        ])
        ->assertRedirect();

    expect($project->fresh()->status)->toBe('completed')
        ->and($unfinishedTask->fresh()->status)->toBe('cancelled')
        ->and($unfinishedTask->fresh()->cancelled_by)->toBe($manager->id)
        ->and($unfinishedTask->fresh()->cancelled_at)->not->toBeNull()
        ->and($completedTask->fresh()->status)->toBe('completed')
        ->and($reviewTask->fresh()->status)->toBe('waiting_review')
        ->and($project->completionExceptions()->count())->toBe(0);

    $this->actingAs($manager)
        ->get(route('project-manager.projects.show', $project))
        ->assertOk()
        ->assertSee('Deployment')
        ->assertSee('Selesai')
        ->assertSee('border-emerald-200 bg-emerald-50', false)
        ->assertDontSee('Fase Saat Ini')
        ->assertDontSee('border-red-200 bg-red-50 ring-1 ring-red-100', false);
});

it('accepts revision requests as a list of items', function () {
    [
        'manager' => $manager,
        'project' => $project,
        'task' => $task,
        'employee' => $employee,
    ] = createTaskReviewContext('waiting_review');

    $this->actingAs($manager)
        ->post(route('project-manager.projects.tasks.request-revision', [$project, $task]), [
            'revision_items' => [
                [
                    'title' => 'Validasi formulir',
                    'note' => 'Pastikan seluruh field wajib dicek.',
                ],
                [
                    'title' => 'Tampilan mobile',
                    'note' => 'Rapikan tata letak pada layar kecil.',
                ],
            ],
        ])
        ->assertRedirect();

    $revisionItems = $task->revisionItems()->get();

    expect($task->fresh()->status)->toBe('revision')
        ->and($revisionItems->pluck('note')->all())
        ->toBe([
            'Pastikan seluruh field wajib dicek.',
            'Rapikan tata letak pada layar kecil.',
        ])
        ->and($revisionItems->pluck('title')->all())
        ->toBe(['Validasi formulir', 'Tampilan mobile']);

    $this->actingAs($manager)
        ->get(route('project-manager.projects.tasks.show', [$project, $task]))
        ->assertOk()
        ->assertSee('Riwayat Item Revisi')
        ->assertSee('Validasi formulir')
        ->assertSee('Pastikan seluruh field wajib dicek.')
        ->assertSee('Tampilan mobile')
        ->assertSee('Rapikan tata letak pada layar kecil.');

    $this->actingAs($employee)
        ->get(route('employee.tasks.show', $task))
        ->assertOk()
        ->assertSee('Item Revisi')
        ->assertSee('Validasi formulir')
        ->assertSee('Pastikan seluruh field wajib dicek.')
        ->assertSee('Tampilan mobile')
        ->assertSee('Rapikan tata letak pada layar kecil.');
});

it('allows an employee to resolve a revision item with multiple proof files', function () {
    Storage::fake('local');
    [
        'manager' => $manager,
        'employee' => $employee,
        'task' => $task,
    ] = createTaskReviewContext('revision');
    $task->update(['review_cycle' => 1]);
    $revisionItem = RevisionItem::create([
        'task_id' => $task->id,
        'cycle' => 1,
        'created_by' => $manager->id,
        'note' => RevisionItem::encodeTitleAndNote('Fix validation', 'Correct the form validation.'),
        'status' => 'open',
    ]);

    $this->actingAs($employee)
        ->get(route('employee.tasks.show', $task))
        ->assertOk()
        ->assertSee('data-file-dropzone', false)
        ->assertSee('multiple', false);

    $this->actingAs($employee)
        ->patch(route('employee.tasks.revisions.update', [$task, $revisionItem]), [
            'completion_note' => 'Validation has been corrected.',
            'attachments' => [
                UploadedFile::fake()->create('validation-proof.pdf', 10, 'application/pdf'),
                UploadedFile::fake()->create('validation-screenshot.jpg', 10, 'image/jpeg'),
            ],
        ])
        ->assertRedirect(route('employee.tasks.show', $task));

    expect($revisionItem->fresh()->status)->toBe('resolved')
        ->and($revisionItem->attachments()->count())->toBe(2)
        ->and($task->fresh()->status)->toBe('in_progress');

    foreach ($revisionItem->attachments as $attachment) {
        Storage::disk('local')->assertExists($attachment->file_path);
    }
});

it('keeps revision history through follow-up cycles until approval', function () {
    [
        'manager' => $manager,
        'employee' => $employee,
        'project' => $project,
        'task' => $task,
    ] = createTaskReviewContext();
    addCompletedReviewSubtask($task, $employee);

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $task))
        ->assertRedirect();

    $this->actingAs($manager)
        ->get(route('project-manager.projects.tasks.show', [$project, $task]))
        ->assertOk()
        ->assertSee('Daftar item revisi')
        ->assertSee('Tambah item revisi');

    $this->actingAs($manager)
        ->post(route('project-manager.projects.tasks.request-revision', [$project, $task]), [
            'revision_notes' => "Fix validation\nImprove mobile layout",
        ])
        ->assertRedirect();

    expect($task->fresh()->status)->toBe('revision')
        ->and($task->revisionItems()->where('cycle', 1)->count())->toBe(2);

    $this->actingAs($employee)
        ->get(route('employee.tasks.show', $task))
        ->assertOk()
        ->assertSee('Fix validation')
        ->assertSee('Improve mobile layout');

    $revisionItems = $task->revisionItems()->where('cycle', 1)->get();

    foreach ($revisionItems as $revisionItem) {
        $this->actingAs($employee)
            ->patch(route('employee.tasks.revisions.update', [$task, $revisionItem]), [
                'status' => 'resolved',
            ])
            ->assertRedirect();
    }

    expect($task->fresh()->status)->toBe('in_progress');

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $task))
        ->assertRedirect();

    $this->actingAs($manager)
        ->post(route('project-manager.projects.tasks.request-revision', [$project, $task]), [
            'revision_notes' => 'Adjust error messages',
        ])
        ->assertRedirect();

    expect($task->fresh()->status)->toBe('revision')
        ->and($task->revisionItems()->where('cycle', 1)->count())->toBe(2)
        ->and($task->revisionItems()->where('cycle', 2)->count())->toBe(1);

    $latestRevision = $task->revisionItems()
        ->where('cycle', 2)
        ->firstOrFail();

    $this->actingAs($employee)
        ->patch(route('employee.tasks.revisions.update', [$task, $latestRevision]), [
            'status' => 'resolved',
        ])
        ->assertRedirect();

    $this->actingAs($employee)
        ->post(route('employee.tasks.submit', $task))
        ->assertRedirect();

    $this->actingAs($manager)
        ->post(route('project-manager.projects.tasks.approve', [$project, $task]))
        ->assertRedirect();

    expect($task->fresh()->status)->toBe('completed')
        ->and($task->revisionItems()->count())->toBe(3);
});

it('does not allow a manager outside the project to review its task', function () {
    ['project' => $project, 'task' => $task] = createTaskReviewContext('waiting_review');
    $otherManager = User::factory()->create([
        'username' => fake()->unique()->userName(),
        'role' => 'project_manager',
        'must_change_password' => false,
    ]);

    $this->actingAs($otherManager)
        ->post(route('project-manager.projects.tasks.approve', [$project, $task]))
        ->assertForbidden();

    expect($task->fresh()->status)->toBe('waiting_review');
});
