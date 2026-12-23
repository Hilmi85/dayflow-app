<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_owner_can_add_a_task(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);

        $this->actingAs($user)->post(route('projects.tasks.store', $project), [
            'title' => 'Write docs',
            'priority' => 'high',
            'due_on' => '2026-12-30',
        ])->assertRedirect(route('projects.show', $project));

        $task = Task::sole();
        $this->assertSame($user->id, $task->user_id);
        $this->assertSame($project->id, $task->project_id);
        $this->assertSame('Write docs', $task->title);
        $this->assertSame(TaskStatus::Todo, $task->status);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertSame('2026-12-30', $task->due_on->toDateString());
    }

    public function test_task_defaults_are_applied(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);

        $this->actingAs($user)->post(route('projects.tasks.store', $project), ['title' => 'Simple task'])
            ->assertSessionHasNoErrors();

        $task = Task::sole();
        $this->assertSame(TaskStatus::Todo, $task->status);
        $this->assertSame(TaskPriority::Medium, $task->priority);
        $this->assertNull($task->due_on);
    }

    public function test_task_validation_rejects_invalid_input(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);

        $this->actingAs($user)->post(route('projects.tasks.store', $project), [
            'title' => '',
            'status' => 'blocked',
            'priority' => 'urgent',
            'due_on' => '30-12-2026',
        ])->assertSessionHasErrors(['title', 'status', 'priority', 'due_on']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_user_can_update_task_status_title_priority_and_due_date(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);
        $task = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Old title',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Low,
            'due_on' => '2026-12-24',
        ]);

        // Status-only move from the board.
        $this->actingAs($user)->patch(route('projects.tasks.update', $task), ['status' => 'done'])
            ->assertRedirect(route('projects.show', $project));

        $this->assertSame(TaskStatus::Done, $task->fresh()->status);
        $this->assertSame('Old title', $task->fresh()->title);

        // Full edit.
        $this->actingAs($user)->patch(route('projects.tasks.update', $task), [
            'title' => 'New title',
            'priority' => 'high',
            'due_on' => '',
        ])->assertRedirect(route('projects.show', $project));

        $task->refresh();
        $this->assertSame('New title', $task->title);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertNull($task->due_on);

        $this->actingAs($user)->patch(route('projects.tasks.update', $task), ['status' => 'bogus'])
            ->assertSessionHasErrors(['status']);
    }

    public function test_user_can_delete_a_task(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);
        $task = Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Delete me',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Low,
        ]);

        $this->actingAs($user)->delete(route('projects.tasks.destroy', $task))
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_user_cannot_modify_tasks_in_another_users_project(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $project = Project::create(['user_id' => $owner->id, 'title' => 'Private', 'status' => ProjectStatus::Active]);
        $task = Task::create([
            'user_id' => $owner->id,
            'project_id' => $project->id,
            'title' => 'Owner task',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Medium,
        ]);

        $this->actingAs($intruder)->post(route('projects.tasks.store', $project), ['title' => 'Injected'])->assertForbidden();
        $this->actingAs($intruder)->patch(route('projects.tasks.update', $task), ['status' => 'done'])->assertForbidden();
        $this->actingAs($intruder)->delete(route('projects.tasks.destroy', $task))->assertForbidden();

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Owner task', 'status' => 'todo']);
    }
}
