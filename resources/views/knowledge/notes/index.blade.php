@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">{{ __('Notes') }} · {{ config('app.name') }}</x-slot>

    <x-page-header title="Notes" description="Capture ideas, references, and bookmarks.">
        <x-slot:actions>
            <div class="flex w-full flex-nowrap items-center justify-end gap-2 sm:w-auto">
                <x-link-button variant="secondary" href="{{ route('knowledge.categories.index') }}" icon="tags">{{ __('Categories & tags') }}</x-link-button>
                <x-link-button variant="primary" href="{{ route('knowledge.notes.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('New note') }}</x-link-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    @php
        $advancedFilters = array_filter([
            'category_id' => $filters['category_id'] ?? null,
            'tag_id' => $filters['tag_id'] ?? null,
            'pinned' => $filters['pinned'] ?? null,
        ], fn ($value) => filled($value));
        $activeAdvancedFilterCount = count($advancedFilters);
        $activeFilterChips = [];

        if (filled($filters['q'] ?? null)) {
            $activeFilterChips[] = [
                'label' => __('Search: :value', ['value' => Str::limit($filters['q'], 20)]),
                'url' => route('knowledge.notes.index', array_filter(array_merge($filters, ['q' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['category_id'] ?? null)) {
            $categoryName = $categories->firstWhere('id', (int) $filters['category_id'])?->name ?? 'Category #'.$filters['category_id'];
            $activeFilterChips[] = [
                'label' => __('Category: :value', ['value' => Str::limit($categoryName, 20)]),
                'url' => route('knowledge.notes.index', array_filter(array_merge($filters, ['category_id' => null]), fn ($value) => filled($value))),
            ];
        }
        if (filled($filters['tag_id'] ?? null)) {
            $tagName = $tags->firstWhere('id', (int) $filters['tag_id'])?->name ?? 'Tag #'.$filters['tag_id'];
            $activeFilterChips[] = [
                'label' => __('Tag: :value', ['value' => Str::limit($tagName, 20)]),
                'url' => route('knowledge.notes.index', array_filter(array_merge($filters, ['tag_id' => null]), fn ($value) => filled($value))),
            ];
        }
        if (isset($filters['pinned'])) {
            $activeFilterChips[] = [
                'label' => $filters['pinned'] === '1' ? 'Pinned only' : 'Not pinned',
                'url' => route('knowledge.notes.index', array_filter(array_merge($filters, ['pinned' => null]), fn ($value) => filled($value))),
            ];
        }
    @endphp

    <div class="mt-6 space-y-4 lg:space-y-6">
        <!-- Desktop filters -->
        <form method="GET" action="{{ route('knowledge.notes.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card hidden gap-4 p-4 lg:grid lg:grid-cols-5 lg:items-end" aria-label="{{ __('Note filters') }}">
            <div class="lg:col-span-2">
                <x-input-label for="q" value="Search" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="{{ __('Search title or content') }}" />
            </div>
            <div>
                <x-input-label for="category_id" value="Category" />
                <x-select-input id="category_id" name="category_id" class="mt-1 block w-full">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div>
                <x-input-label for="tag_id" value="Tag" />
                <x-select-input id="tag_id" name="tag_id" class="mt-1 block w-full">
                    <option value="">{{ __('All tags') }}</option>
                    @foreach ($tags as $tag)
                        <option value="{{ $tag->id }}" @selected((string) ($filters['tag_id'] ?? '') === (string) $tag->id)>#{{ $tag->name }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div>
                <x-input-label for="pinned" value="Pinned" />
                <x-select-input id="pinned" name="pinned" class="mt-1 block w-full">
                    <option value="">{{ __('Any') }}</option>
                    <option value="1" @selected(($filters['pinned'] ?? '') === '1')>{{ __('Pinned only') }}</option>
                    <option value="0" @selected(($filters['pinned'] ?? '') === '0')>{{ __('Not pinned') }}</option>
                </x-select-input>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 lg:col-span-5">
                <x-primary-button type="submit" icon="filter">{{ __('Apply filters') }}</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('knowledge.notes.index') }}" icon="rotate-ccw">{{ __('Reset') }}</x-link-button>
            </div>
        </form>

        <!-- Mobile filters and notes share one card, matching the Transactions layout -->
        <div class="card overflow-hidden">
            <div class="relative z-20 border-b border-line-subtle lg:hidden" x-data="{ filtersOpen: false }" x-on:click.outside="filtersOpen = false" x-on:keydown.escape.window="filtersOpen = false">
                <form method="GET" action="{{ route('knowledge.notes.index') }}" x-data="submitForm()" x-on:submit="submit($event)" aria-label="{{ __('Mobile note filters') }}">
                    <div class="flex items-center gap-2 px-2.5 py-2">
                        <div class="relative min-w-0 flex-1">
                            <label for="q-mobile" class="sr-only">{{ __('Search notes') }}</label>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                            <input id="q-mobile" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search notes') }}" enterkeyhint="search" autocomplete="off" class="field h-9 min-h-0 w-full rounded-xl py-1.5 pl-9 pr-10 text-base">
                            <button type="submit" x-bind:disabled="submitting" class="absolute right-1 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-subtle hover:text-primary disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" aria-label="{{ __('Search notes') }}">
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="filtersOpen = !filtersOpen"
                            aria-controls="mobile-note-filters"
                            x-bind:aria-expanded="filtersOpen.toString()"
                            x-bind:aria-label="filtersOpen ? @js(__('Close note filters')) : @js(__('Open note filters'))"
                            @class([
                                'relative inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface',
                                'border-brand-500/30 bg-accent-soft text-accent-soft-ink' => $activeAdvancedFilterCount > 0,
                                'border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink' => $activeAdvancedFilterCount === 0,
                            ])
                        >
                            <x-icon name="filter" class="h-4 w-4" />
                            @if ($activeAdvancedFilterCount > 0)
                                <span class="absolute -right-1 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full border-2 border-surface bg-primary px-1 text-[9px] font-bold leading-none text-white">{{ $activeAdvancedFilterCount }}</span>
                            @endif
                            <span class="sr-only">{{ __('Filters') }}</span>
                        </button>
                    </div>
                    @if ($activeFilterChips !== [])
                        <div class="flex items-center gap-1.5 overflow-x-auto border-t border-line-subtle px-2.5 pb-2 pt-0.5" aria-label="{{ __('Active filters') }}">
                            @foreach ($activeFilterChips as $chip)
                                <a href="{{ $chip['url'] }}" class="inline-flex h-6 shrink-0 items-center gap-1 rounded-full bg-accent-soft px-2 text-[10px] font-semibold text-accent-soft-ink transition hover:bg-brand-100" aria-label="Remove filter {{ $chip['label'] }}">
                                    <span class="whitespace-nowrap">{{ $chip['label'] }}</span>
                                    <x-icon name="x" class="h-2.5 w-2.5" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <div
                        id="mobile-note-filters"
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
                                    <p class="text-xs font-semibold text-ink">{{ __('Refine notes') }}</p>
                                    <p class="text-[10px] text-ink-muted">{{ __('Category, tag, and pin status') }}</p>
                                </div>
                            </div>
                            <a href="{{ route('knowledge.notes.index') }}" class="shrink-0 rounded-lg px-2 py-1.5 text-[11px] font-semibold text-ink-muted transition hover:bg-surface-muted hover:text-primary">{{ __('Reset') }}</a>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="min-w-0">
                                <label for="category-mobile" class="block text-[10px] font-semibold text-ink-muted">{{ __('Category') }}</label>
                                <select id="category-mobile" name="category_id" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                                    <option value="">{{ __('All categories') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="min-w-0">
                                <label for="tag-mobile" class="block text-[10px] font-semibold text-ink-muted">{{ __('Tag') }}</label>
                                <select id="tag-mobile" name="tag_id" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                                    <option value="">{{ __('All tags') }}</option>
                                    @foreach ($tags as $tag)
                                        <option value="{{ $tag->id }}" @selected((string) ($filters['tag_id'] ?? '') === (string) $tag->id)>#{{ $tag->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="min-w-0 col-span-2">
                                <label for="pinned-mobile" class="block text-[10px] font-semibold text-ink-muted">{{ __('Pinned') }}</label>
                                <select id="pinned-mobile" name="pinned" class="field mt-1 h-9 min-h-0 w-full rounded-lg px-2 py-1.5 text-base">
                                    <option value="">{{ __('Any') }}</option>
                                    <option value="1" @selected(($filters['pinned'] ?? '') === '1')>{{ __('Pinned only') }}</option>
                                    <option value="0" @selected(($filters['pinned'] ?? '') === '0')>{{ __('Not pinned') }}</option>
                                </select>
                            </div>
                        </div>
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

            @if ($notes->isEmpty())
                <div class="p-5">
                    <x-empty-state title="No notes found" description="Create a note to keep an idea, checklist, or bookmark close at hand.">
                        <x-slot:action>
                            <x-link-button variant="primary" href="{{ route('knowledge.notes.create') }}"><x-icon name="plus" class="h-4 w-4" />{{ __('New note') }}</x-link-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="p-3 sm:p-4">
                    <div class="grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-3">
                        @foreach ($notes as $note)
                            <article class="card card-hover flex min-w-0 flex-col p-3 sm:p-5">
                                <div class="flex min-w-0 flex-col items-start gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <h2 class="line-clamp-2 text-sm font-semibold leading-snug text-ink sm:text-base">
                                        <a href="{{ route('knowledge.notes.show', $note) }}" class="rounded-sm transition hover:text-accent-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">{{ $note->title }}</a>
                                    </h2>
                                    @if ($note->is_pinned)
                                        <x-status-badge color="amber" size="compact"><x-icon name="pin" class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5" />{{ __('Pinned') }}</x-status-badge>
                                    @endif
                                </div>

                                @if ($note->body)
                                    <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-ink-muted sm:text-sm">{{ Str::limit($note->body, 180) }}</p>
                                @endif

                                <div class="mt-3 flex flex-wrap items-center gap-1.5 sm:mt-4 sm:gap-2">
                                    @if ($note->category)
                                        <x-status-badge color="brand" size="compact"><x-icon name="folder" class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5" /><span class="truncate">{{ $note->category->name }}</span></x-status-badge>
                                    @endif
                                    @foreach ($note->tags as $tag)
                                        <x-status-badge size="compact"><span class="truncate">#{{ $tag->name }}</span></x-status-badge>
                                    @endforeach
                                </div>

                                <div class="mt-auto flex flex-col items-start gap-3 pt-4 sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:pt-5">
                                    <span class="text-[10px] text-ink-muted sm:text-xs">Updated {{ $note->updated_at->locale(app()->getLocale())->diffForHumans() }}</span>
                                    <div class="flex items-center gap-1.5 sm:gap-2">
                                        <a href="{{ route('knowledge.notes.edit', $note) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80"><x-icon name="pencil" class="h-3.5 w-3.5" />{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('knowledge.notes.pin', $note) }}" x-data="submitForm()" x-on:submit="submit($event)">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line bg-surface-muted px-1.5 py-0 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink disabled:opacity-60" x-bind:disabled="submitting"><x-icon :name="$note->is_pinned ? 'pin-off' : 'pin'" class="h-3.5 w-3.5" />{{ __($note->is_pinned ? 'Unpin' : 'Pin') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-line-subtle px-4 py-3">{{ $notes->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
