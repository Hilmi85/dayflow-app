@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">{{ $project->title }} · Projects · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <div>
            <a href="{{ route('projects.index') }}" class="inline-flex min-h-7 items-center gap-1 rounded-md bg-accent-soft px-2 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80"><x-icon name="arrow-left" class="h-3.5 w-3.5" />{{ __('All projects') }}</a>
        </div>

        @php
            $badgeColor = match ($project->status->value) {
                'active' => 'brand',
                'paused' => 'amber',
                'completed' => 'green',
                default => 'slate',
            };

            $taskStatusTones = [
                'todo' => [
                    'badge' => 'slate',
                    'icon' => 'circle',
                    'dot' => 'bg-ink-muted',
                    'column' => 'border-t-line-strong',
                    'count' => 'bg-surface text-ink-muted ring-line',
                    'action' => 'border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink',
                ],
                'in_progress' => [
                    'badge' => 'brand',
                    'icon' => 'clock',
                    'dot' => 'bg-accent',
                    'column' => 'border-t-accent',
                    'count' => 'bg-accent-soft text-accent-soft-ink ring-accent/20',
                    'action' => 'border-accent/30 bg-accent-soft text-accent-soft-ink hover:bg-accent/15',
                ],
                'done' => [
                    'badge' => 'green',
                    'icon' => 'check',
                    'dot' => 'bg-success',
                    'column' => 'border-t-success',
                    'count' => 'bg-success-soft text-success-soft-ink ring-success-line',
                    'action' => 'border-success-line bg-success-soft text-success-soft-ink hover:bg-success-line',
                ],
            ];
        @endphp

        <!-- Project header -->
        <section class="card p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $project->title }}</h1>
                        <x-status-badge :color="$badgeColor">{{ $project->status->label() }}</x-status-badge>
                    </div>
                    @if ($project->description)
                        <p class="mt-2 max-w-2xl whitespace-pre-line text-sm leading-relaxed text-ink-muted">{{ $project->description }}</p>
                    @endif
                    <p class="mt-3 text-xs text-ink-muted">
                        {{ __('Deadline:') }} {{ $project->deadline?->locale(app()->getLocale())->translatedFormat('j M Y') ?? __('None') }} &middot; {{ $taskCount }} {{ $taskCount === 1 ? __('Task') : __('Tasks') }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <x-link-button variant="secondary" href="{{ route('projects.edit', $project) }}"><x-icon name="pencil" class="h-4 w-4" />{{ __('Edit') }}</x-link-button>
                    <form method="POST" action="{{ route('projects.destroy', $project) }}" x-data="submitForm(@js(__('Delete this project and all of its tasks?')))" x-on:submit="submit($event)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex min-h-8 items-center justify-center gap-1 rounded-md border border-danger-line bg-danger-soft px-2 py-0 text-sm font-semibold text-danger-soft-ink transition hover:bg-danger-line focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-not-allowed disabled:opacity-60" x-bind:disabled="submitting"><x-icon name="trash-2" class="h-3.5 w-3.5" />{{ __('Delete') }}</button>
                    </form>
                </div>
            </div>

            <div class="mt-5">
                <div class="flex items-center justify-between text-xs text-ink-muted">
                    <span>{{ __('Progress') }}</span>
                    <span>{{ $progressPercent }}%</span>
                </div>
                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-surface-subtle" role="progressbar" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Project progress') }}">
                    <div class="df-progress-fill h-2 rounded-full bg-accent" style="width: {{ $progressPercent }}%"></div>
                </div>
            </div>
        </section>

        <!-- Add task -->
        <section class="card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-base font-semibold text-ink"><x-icon name="list-todo" class="h-4 w-4 text-ink-muted" />{{ __('Add a task') }}</h2>
            <x-error-summary class="!mb-0 mt-4" />
            <form method="POST" action="{{ route('projects.tasks.store', $project) }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end" x-data="submitForm()" x-on:submit="submit($event)">
                @csrf
                <div class="sm:col-span-2">
                    <x-input-label for="task_title" value="Task" />
                    <x-text-input id="task_title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" maxlength="200" placeholder="{{ __('e.g. Draft landing page copy') }}" required />
                </div>
                <div>
                    <x-input-label for="task_priority" value="Priority" />
                    <x-select-input id="task_priority" name="priority" class="mt-1 block w-full">
                        <option value="low" @selected(old('priority', 'medium') === 'low')>{{ __('Low') }}</option>
                        <option value="medium" @selected(old('priority', 'medium') === 'medium')>{{ __('Medium') }}</option>
                        <option value="high" @selected(old('priority', 'medium') === 'high')>{{ __('High') }}</option>
                    </x-select-input>
                </div>
                <div>
                    <x-input-label for="task_due_on" value="Due date" />
                    <x-text-input id="task_due_on" name="due_on" type="date" class="mt-1 block w-full" :value="old('due_on')" />
                </div>
                <div>
                    <x-primary-button class="w-full" icon="plus">{{ __('Add task') }}</x-primary-button>
                </div>
            </form>
        </section>

        <!-- Task board -->
        <section aria-label="{{ __('Task board') }}" class="grid gap-4 md:grid-cols-3">
            @foreach ($columns as $column)
                @php($columnTone = $taskStatusTones[$column['status']->value])
                <div @class([
                    'flex flex-col rounded-xl border-x border-b border-line border-t-4 bg-surface-muted/60 p-3',
                    $columnTone['column'],
                ])>
                    <div class="flex items-center justify-between gap-2 border-b border-line-subtle px-1 pb-2">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $columnTone['dot'] }}" aria-hidden="true"></span>
                            {{ $column['status']->label() }}
                        </h2>
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $columnTone['count'] }}">{{ $column['tasks']->count() }}</span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($column['tasks'] as $task)
                            @php($taskTone = $taskStatusTones[$task->status->value])
                            <article class="card p-4" data-task-status="{{ $task->status->value }}">
                                <p class="text-sm font-medium leading-snug text-ink">{{ $task->title }}</p>

                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <x-status-badge :color="$taskTone['badge']" data-status-badge="{{ $task->status->value }}">{{ $task->status->label() }}</x-status-badge>
                                    <x-status-badge :color="match ($task->priority->value) { 'high' => 'red', 'medium' => 'amber', default => 'slate' }">{{ $task->priority->label() }}</x-status-badge>
                                    @if ($task->due_on)
                                        <span class="text-xs text-ink-muted">{{ __('Due :date', ['date' => $task->due_on->locale(app()->getLocale())->translatedFormat('j M Y')]) }}</span>
                                    @endif
                                </div>

                                <!-- Move controls -->
                                <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                    @foreach (\App\Enums\TaskStatus::cases() as $target)
                                        @if ($target->value !== $task->status->value)
                                            @php($targetTone = $taskStatusTones[$target->value])
                                            <form method="POST" action="{{ route('projects.tasks.update', $task) }}" x-data="submitForm()" x-on:submit="submit($event)">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $target->value }}">
                                                <button type="submit" @class([
                                                    'inline-flex min-h-7 items-center gap-1 rounded-md border px-2 py-0 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:opacity-60',
                                                    $targetTone['action'],
                                                ]) data-target-status="{{ $target->value }}" x-bind:disabled="submitting">
                                                    <x-icon :name="$targetTone['icon']" class="h-3.5 w-3.5" />
                                                    {{ $target === \App\Enums\TaskStatus::Done ? __('Mark done') : __('Move to :status', ['status' => $target->label()]) }}
                                                </button>
                                            </form>
                                        @endif
                                    @endforeach
                                </div>

                                <!-- Edit / delete -->
                                <details class="mt-3 border-t border-line-subtle pt-2">
                                    <summary class="inline-flex min-h-7 cursor-pointer items-center gap-1 rounded-md bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"><x-icon name="pencil" class="h-3.5 w-3.5" />{{ __('Edit task') }}</summary>
                                    <form method="POST" action="{{ route('projects.tasks.update', $task) }}" class="mt-3 space-y-3" x-data="submitForm()" x-on:submit="submit($event)">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label for="edit-title-{{ $task->id }}" class="text-xs font-medium text-ink-muted">{{ __('Title') }}</label>
                                            <x-text-input id="edit-title-{{ $task->id }}" name="title" type="text" class="mt-1 block w-full text-sm" :value="$task->title" maxlength="200" required />
                                        </div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label for="edit-priority-{{ $task->id }}" class="text-xs font-medium text-ink-muted">{{ __('Priority') }}</label>
                                                <x-select-input id="edit-priority-{{ $task->id }}" name="priority" class="mt-1 block w-full text-sm">
                                                    @foreach (\App\Enums\TaskPriority::cases() as $priority)
                                                        <option value="{{ $priority->value }}" @selected($task->priority === $priority)>{{ $priority->label() }}</option>
                                                    @endforeach
                                                </x-select-input>
                                            </div>
                                            <div>
                                                <label for="edit-due-{{ $task->id }}" class="text-xs font-medium text-ink-muted">{{ __('Due date') }}</label>
                                                <x-text-input id="edit-due-{{ $task->id }}" name="due_on" type="date" class="mt-1 block w-full text-sm" :value="$task->due_on?->format('Y-m-d')" />
                                            </div>
                                        </div>
                                        <button type="submit" class="inline-flex min-h-8 w-full items-center justify-center gap-1 rounded-md bg-primary px-2 py-0 text-sm font-semibold text-white transition hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-60" x-bind:disabled="submitting"><x-icon name="check" class="h-3.5 w-3.5" x-show="!submitting" /><x-icon name="loader-circle" class="h-3.5 w-3.5 animate-spin" x-show="submitting" x-cloak />{{ __('Save task') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('projects.tasks.destroy', $task) }}" class="mt-2" x-data="submitForm(@js(__('Delete this task?')))" x-on:submit="submit($event)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting"><x-icon name="trash-2" class="h-3.5 w-3.5" />{{ __('Delete task') }}</button>
                                    </form>
                                </details>
                            </article>
                        @empty
                            <p class="rounded-lg border border-dashed border-line px-4 py-6 text-center text-xs text-ink-muted">{{ __('No tasks here.') }}</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </section>
    </div>
</x-app-layout>
