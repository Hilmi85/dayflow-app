@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">Projects · {{ config('app.name') }}</x-slot>

    <x-page-header title="Projects" description="Track projects and move tasks from To Do to Done.">
        <x-slot:actions>
            <x-link-button variant="primary" href="{{ route('projects.create') }}"><x-icon name="plus" class="h-4 w-4" />New project</x-link-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <form method="GET" action="{{ route('projects.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card grid gap-4 p-4 sm:grid-cols-3 lg:items-end">
            <div class="sm:col-span-2">
                <x-input-label for="q" value="Search" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="Search title or description" />
            </div>
            <div>
                <x-input-label for="status" value="Status" />
                <x-select-input id="status" name="status" class="mt-1 block w-full">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 sm:col-span-3">
                <x-primary-button type="submit" icon="filter">Apply filters</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('projects.index') }}" icon="rotate-ccw">Reset</x-link-button>
            </div>
        </form>

        @if ($projects->isEmpty())
            <div class="card p-5">
                <x-empty-state title="No projects yet" description="Create a project to start organizing tasks and tracking progress.">
                    <x-slot:action>
                        <x-link-button variant="primary" href="{{ route('projects.create') }}"><x-icon name="plus" class="h-4 w-4" />New project</x-link-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($projects as $project)
                    @php
                        $progress = $project->progressPercent();
                        $badgeColor = match ($project->status->value) {
                            'active' => 'brand',
                            'paused' => 'amber',
                            'completed' => 'green',
                            default => 'slate',
                        };
                    @endphp
                    <article class="card card-hover flex flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-base font-semibold leading-snug text-ink">
                                <a href="{{ route('projects.show', $project) }}" class="rounded-sm transition hover:text-accent-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">{{ $project->title }}</a>
                            </h2>
                            <x-status-badge :color="$badgeColor">{{ $project->status->label() }}</x-status-badge>
                        </div>

                        @if ($project->description)
                            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink-muted">{{ Str::limit($project->description, 160) }}</p>
                        @endif

                        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-ink-muted">Deadline</dt>
                                <dd class="mt-0.5 font-medium text-ink">{{ $project->deadline?->format('j M Y') ?? 'None' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-ink-muted">Tasks</dt>
                                <dd class="mt-0.5 font-medium text-ink">{{ $project->done_tasks_count }}/{{ $project->tasks_count }} done</dd>
                            </div>
                        </dl>

                        <div class="mt-4">
                            <div class="h-2 w-full overflow-hidden rounded-full bg-surface-subtle" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Project progress">
                                <div class="h-2 rounded-full bg-accent" style="width: {{ $progress }}%"></div>
                            </div>
                            <p class="mt-1 text-xs text-ink-muted">{{ $progress }}% complete</p>
                        </div>

                        <div class="mt-auto flex items-center justify-end gap-2 pt-4">
                            <a href="{{ route('projects.edit', $project) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80"><x-icon name="pencil" class="h-3.5 w-3.5" />Edit</a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>{{ $projects->links() }}</div>
        @endif
    </div>
</x-app-layout>
