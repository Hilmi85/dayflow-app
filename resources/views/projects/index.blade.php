@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">Projects · {{ config('app.name') }}</x-slot>

    <x-page-header title="Projects" description="Track projects and move tasks from To Do to Done." />

    @php
        $activeFilters = array_filter([
            'q' => $filters['q'] ?? null,
            'status' => $filters['status'] ?? null,
        ], fn ($value) => filled($value));
        $activeFilterCount = count($activeFilters);

        $activeFilterChips = [];
        if (filled($filters['q'] ?? null)) {
            $activeFilterChips[] = [
                'label' => __('Search: :value', ['value' => Str::limit($filters['q'], 20)]),
                'url' => route('projects.index', array_filter(array_merge($filters, ['q' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['status'] ?? null)) {
            $statusLabel = collect($statuses)->firstWhere('value', $filters['status'])?->label() ?? Str::headline($filters['status']);
            $activeFilterChips[] = [
                'label' => __('Status: :value', ['value' => $statusLabel]),
                'url' => route('projects.index', array_filter(array_merge($filters, ['status' => null]), fn ($value) => filled($value))),
            ];
        }
    @endphp

    <div class="mt-6 space-y-4 lg:space-y-6">
        <div class="flex justify-end">
            <x-link-button variant="primary" href="{{ route('projects.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('New project') }}</x-link-button>
        </div>

        <!-- Desktop filters -->
        <form method="GET" action="{{ route('projects.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card hidden gap-4 p-4 lg:grid lg:grid-cols-3 lg:items-end" aria-label="{{ __('Project filters') }}">
            <div class="lg:col-span-2">
                <x-input-label for="q" value="Search" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="{{ __('Search title or description') }}" />
            </div>
            <div>
                <x-input-label for="status" value="Status" />
                <x-select-input id="status" name="status" class="mt-1 block w-full">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 lg:col-span-3">
                <x-primary-button type="submit" icon="filter">{{ __('Apply filters') }}</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('projects.index') }}" icon="rotate-ccw">{{ __('Reset') }}</x-link-button>
            </div>
        </form>

        <!-- Project filters and results share one card, matching the Transactions layout -->
        <div class="card overflow-hidden">
            <div class="relative z-20 border-b border-line-subtle lg:hidden" x-data="{ filtersOpen: false }" x-on:click.outside="filtersOpen = false" x-on:keydown.escape.window="filtersOpen = false">
                <form method="GET" action="{{ route('projects.index') }}" x-data="submitForm()" x-on:submit="submit($event)" aria-label="{{ __('Mobile project filters') }}">
                    <div class="flex items-center gap-2 px-2.5 py-2">
                        <div class="relative min-w-0 flex-1">
                            <label for="q-mobile" class="sr-only">{{ __('Search projects') }}</label>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                            <input id="q-mobile" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search projects') }}" enterkeyhint="search" autocomplete="off" class="field h-9 min-h-0 w-full rounded-xl py-1.5 pl-9 pr-10 text-base">
                            <button type="submit" x-bind:disabled="submitting" class="absolute right-1 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-subtle hover:text-primary disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" aria-label="{{ __('Search projects') }}">
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="filtersOpen = !filtersOpen"
                            aria-controls="mobile-project-filters"
                            x-bind:aria-expanded="filtersOpen.toString()"
                            x-bind:aria-label="filtersOpen ? @js(__('Close project filters')) : @js(__('Open project filters'))"
                            @class([
                                'relative inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface',
                                'border-brand-500/30 bg-accent-soft text-accent-soft-ink' => $activeFilterCount > 0,
                                'border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink' => $activeFilterCount === 0,
                            ])
                        >
                            <x-icon name="filter" class="h-4 w-4" />
                            @if ($activeFilterCount > 0)
                                <span class="absolute -right-1 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full border-2 border-surface bg-primary px-1 text-[9px] font-bold leading-none text-white">{{ $activeFilterCount }}</span>
                            @endif
                            <span class="sr-only">{{ __('Filters') }}</span>
                        </button>
                    </div>
                    @if ($activeFilterChips !== [])
                        <div class="flex items-center gap-1.5 overflow-x-auto border-t border-line-subtle px-2.5 pb-2 pt-0.5" aria-label="{{ __('Active filters') }}">
                            @foreach ($activeFilterChips as $chip)
                                <a href="{{ $chip['url'] }}" class="inline-flex h-6 shrink-0 items-center gap-1 rounded-full bg-accent-soft px-2 text-[10px] font-semibold text-accent-soft-ink transition hover:bg-brand-100" aria-label="{{ __('Remove filter :name', ['name' => $chip['label']]) }}">
                                    <span class="whitespace-nowrap">{{ $chip['label'] }}</span>
                                    <x-icon name="x" class="h-2.5 w-2.5" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <div
                        id="mobile-project-filters"
                        x-cloak
                        x-show="filtersOpen"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="translate-y-1 opacity-0"
                        x-transition:enter-end="translate-y-0 opacity-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="translate-y-0 opacity-100"
                        x-transition:leave-end="translate-y-1 opacity-0"
                        class="absolute inset-x-2 top-full z-30 mt-1.5 rounded-2xl border border-line bg-surface p-3 shadow-xl shadow-slate-950/15 ring-1 ring-black/5"
                    >
                        <div class="mb-2.5 flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-accent-soft-ink">
                                    <x-icon name="filter" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink">{{ __('Refine projects') }}</p>
                                    <p class="text-[10px] text-ink-muted">{{ __('Choose a project status') }}</p>
                                </div>
                            </div>
                            <a href="{{ route('projects.index') }}" class="shrink-0 rounded-lg px-2 py-1.5 text-[11px] font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-primary">{{ __('Reset') }}</a>
                        </div>
                        <label for="status-mobile" class="block text-[10px] font-semibold text-ink-muted">{{ __('Status') }}</label>
                        <select id="status-mobile" name="status" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                            <option value="">{{ __('All statuses') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <div class="mt-2.5 flex items-center gap-2">
                            <button type="submit" x-bind:disabled="submitting" class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-3 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-hover active:bg-primary-active disabled:opacity-60">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                                {{ __('Apply filters') }}
                            </button>
                            <button type="button" @click="filtersOpen = false" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-ink-muted transition hover:bg-surface-muted hover:text-ink" aria-label="{{ __('Close filters') }}">
                                <x-icon name="x" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            @if ($projects->isEmpty())
                <div class="p-5">
                    <x-empty-state title="No projects yet" description="Create a project to start organizing tasks and tracking progress." />
                </div>
            @else
                <div class="p-3 sm:p-4">
                    <div class="grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-3">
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
                            <article class="card card-hover flex min-w-0 flex-col p-3 sm:p-5">
                                <div class="flex min-w-0 flex-col items-start gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <h2 class="line-clamp-2 text-sm font-semibold leading-snug text-ink sm:text-base">
                                        <a href="{{ route('projects.show', $project) }}" class="rounded-sm transition hover:text-accent-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">{{ $project->title }}</a>
                                    </h2>
                                    <x-status-badge :color="$badgeColor">{{ $project->status->label() }}</x-status-badge>
                                </div>
                                @if ($project->description)
                                    <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-ink-muted sm:text-sm">{{ Str::limit($project->description, 160) }}</p>
                                @endif
                                <dl class="mt-3 grid grid-cols-2 gap-2 text-[10px] sm:mt-4 sm:gap-3 sm:text-sm">
                                    <div>
                                        <dt class="text-[9px] text-ink-muted sm:text-xs">{{ __('Deadline') }}</dt>
                                        <dd class="mt-0.5 font-medium leading-tight text-ink sm:text-sm">{{ $project->deadline?->locale(app()->getLocale())->translatedFormat('j M Y') ?? __('None') }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[9px] text-ink-muted sm:text-xs">{{ __('Tasks') }}</dt>
                                        <dd class="mt-0.5 font-medium leading-tight text-ink sm:text-sm">{{ $project->done_tasks_count }}/{{ $project->tasks_count }} {{ __('Done') }}</dd>
                                    </div>
                                </dl>
                                <div class="mt-3 sm:mt-4">
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-subtle sm:h-2" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Project progress') }}">
                                        <div class="h-1.5 rounded-full bg-accent sm:h-2" style="width: {{ $progress }}%"></div>
                                    </div>
                                    <p class="mt-1 text-[10px] text-ink-muted sm:text-xs">{{ $progress }}% complete</p>
                                </div>
                                <div class="mt-auto flex items-center justify-end gap-2 pt-3 sm:pt-4">
                                    <a href="{{ route('projects.edit', $project) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80"><x-icon name="pencil" class="h-3.5 w-3.5" />{{ __('Edit') }}</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
                <div class="border-t border-line-subtle px-4 py-3">{{ $projects->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
