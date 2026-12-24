<?php

namespace App\Http\Controllers\Projects;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Project;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ProjectStatus::class)],
        ]);

        $projects = $request->user()->projects()
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn (Builder $query) => $query->where('status', TaskStatus::Done->value),
            ])
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(
                fn (Builder $inner) => $inner->where('title', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%')
            ))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderBy('deadline')
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        return view('projects.index', [
            'projects' => $projects,
            'filters' => $filters,
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return view('projects.create', [
            'project' => new Project(['status' => ProjectStatus::Planned]),
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $project = $request->user()->projects()->create($request->validated());

        return redirect()->route('projects.show', $project)->with('status', __('Project created.'));
    }

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        $tasks = $project->tasks()->orderBy('due_on')->orderBy('id')->get();
        $grouped = $tasks->groupBy(fn ($task) => $task->status->value);

        $columns = [];

        foreach (TaskStatus::cases() as $status) {
            $columns[$status->value] = [
                'status' => $status,
                'tasks' => $grouped->get($status->value, collect()),
            ];
        }

        $doneCount = $grouped->get(TaskStatus::Done->value, collect())->count();

        return view('projects.show', [
            'project' => $project,
            'columns' => $columns,
            'progressPercent' => Decimal::percent($doneCount, $tasks->count()),
            'taskCount' => $tasks->count(),
        ]);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('projects.edit', [
            'project' => $project,
            'statuses' => ProjectStatus::cases(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $project->update($request->validated());

        return redirect()->route('projects.show', $project)->with('status', __('Project updated.'));
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')->with('status', __('Project and its tasks deleted.'));
    }
}
