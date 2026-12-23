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

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_projects(): void
    {
        $this->get(route('projects.index'))->assertRedirect(route('login'));
        $this->post(route('projects.store'), [])->assertRedirect(route('login'));
    }

    public function test_user_can_create_update_and_delete_a_project(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('projects.store'), [
            'title' => 'Dayflow launch',
            'description' => 'Ship the first version.',
            'status' => 'active',
            'deadline' => '2027-01-31',
        ])->assertSessionHasNoErrors();

        $project = Project::sole();
        $this->assertSame($user->id, $project->user_id);
        $this->assertSame(ProjectStatus::Active, $project->status);
        $this->assertSame('2027-01-31', $project->deadline->toDateString());

        $this->actingAs($user)->put(route('projects.update', $project), [
            'title' => 'Dayflow 1.0',
            'description' => '',
            'status' => 'completed',
            'deadline' => '',
        ])->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame('Dayflow 1.0', $project->title);
        $this->assertSame(ProjectStatus::Completed, $project->status);
        $this->assertNull($project->deadline);

        Task::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Task',
            'status' => TaskStatus::Todo,
            'priority' => TaskPriority::Medium,
        ]);

        $this->actingAs($user)->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_project_validation_rejects_invalid_input(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('projects.store'), [
            'title' => '',
            'status' => 'archived',
            'deadline' => '31-01-2027',
        ])->assertSessionHasErrors(['title', 'status', 'deadline']);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_user_cannot_access_another_users_project(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $project = Project::create(['user_id' => $owner->id, 'title' => 'Private', 'status' => ProjectStatus::Active]);

        $this->actingAs($intruder)->get(route('projects.show', $project))->assertForbidden();
        $this->actingAs($intruder)->get(route('projects.edit', $project))->assertForbidden();
        $this->actingAs($intruder)->put(route('projects.update', $project), ['title' => 'Hacked', 'status' => 'active'])->assertForbidden();
        $this->actingAs($intruder)->delete(route('projects.destroy', $project))->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'title' => 'Private']);
    }

    public function test_index_lists_only_own_projects_with_progress_and_filters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $active = Project::create([
            'user_id' => $user->id,
            'title' => 'Website redesign',
            'description' => 'Refresh the marketing site',
            'status' => ProjectStatus::Active,
        ]);
        Project::create(['user_id' => $user->id, 'title' => 'Reading list', 'status' => ProjectStatus::Planned]);
        Project::create(['user_id' => $other->id, 'title' => 'Secret project', 'status' => ProjectStatus::Active]);

        Task::create(['user_id' => $user->id, 'project_id' => $active->id, 'title' => 'Done task', 'status' => TaskStatus::Done, 'priority' => TaskPriority::Low]);
        Task::create(['user_id' => $user->id, 'project_id' => $active->id, 'title' => 'Open task', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::High]);
        Task::create(['user_id' => $user->id, 'project_id' => $active->id, 'title' => 'Half task', 'status' => TaskStatus::InProgress, 'priority' => TaskPriority::Medium]);

        $this->actingAs($user)->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Website redesign')
            ->assertSee('Reading list')
            ->assertSee('1/3 done')
            ->assertSee('33% complete')
            ->assertDontSee('Secret project');

        $this->actingAs($user)->get(route('projects.index', ['status' => 'planned']))
            ->assertOk()
            ->assertSee('Reading list')
            ->assertDontSee('Website redesign');

        $this->actingAs($user)->get(route('projects.index', ['q' => 'marketing']))
            ->assertOk()
            ->assertSee('Website redesign')
            ->assertDontSee('Reading list');
    }

    public function test_show_groups_tasks_into_three_columns_and_calculates_progress(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'title' => 'Launch', 'status' => ProjectStatus::Active]);

        Task::create(['user_id' => $user->id, 'project_id' => $project->id, 'title' => 'Plan tasks', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::High]);
        Task::create(['user_id' => $user->id, 'project_id' => $project->id, 'title' => 'Build module', 'status' => TaskStatus::Done, 'priority' => TaskPriority::Medium]);

        $response = $this->actingAs($user)->get(route('projects.show', $project));

        $response->assertOk()
            ->assertSee('Plan tasks')
            ->assertSee('Build module')
            ->assertSee('To Do')
            ->assertSee('In Progress')
            ->assertSee('Done')
            ->assertViewHas('taskCount', 2)
            ->assertViewHas('progressPercent', 50);

        $columns = $response->viewData('columns');
        $this->assertSame(['todo', 'in_progress', 'done'], array_keys($columns));
        $this->assertCount(1, $columns['todo']['tasks']);
        $this->assertCount(0, $columns['in_progress']['tasks']);
        $this->assertCount(1, $columns['done']['tasks']);
    }

    public function test_projects_are_paginated(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 14; $i++) {
            Project::create(['user_id' => $user->id, 'title' => "Project {$i}", 'status' => ProjectStatus::Planned]);
        }

        $this->actingAs($user)->get(route('projects.index'))
            ->assertOk()
            ->assertViewHas('projects', fn ($paginator) => $paginator->total() === 14 && $paginator->count() === 12);
    }
}
