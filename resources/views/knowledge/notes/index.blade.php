@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">Notes · Knowledge · {{ config('app.name') }}</x-slot>

    <x-page-header title="Notes" description="Capture ideas, references, and bookmarks.">
        <x-slot:actions>
            <x-link-button variant="secondary" href="{{ route('knowledge.categories.index') }}" icon="tags">Categories &amp; tags</x-link-button>
            <x-link-button variant="primary" href="{{ route('knowledge.notes.create') }}"><x-icon name="plus" class="h-4 w-4" />New note</x-link-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <form method="GET" action="{{ route('knowledge.notes.index') }}" x-data="submitForm()" x-on:submit="submit($event)" class="card grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <div class="lg:col-span-2">
                <x-input-label for="q" value="Search" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="$filters['q'] ?? ''" placeholder="Search title or content" />
            </div>
            <div>
                <x-input-label for="category_id" value="Category" />
                <x-select-input id="category_id" name="category_id" class="mt-1 block w-full">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div>
                <x-input-label for="tag_id" value="Tag" />
                <x-select-input id="tag_id" name="tag_id" class="mt-1 block w-full">
                    <option value="">All tags</option>
                    @foreach ($tags as $tag)
                        <option value="{{ $tag->id }}" @selected((string) ($filters['tag_id'] ?? '') === (string) $tag->id)>{{ $tag->name }}</option>
                    @endforeach
                </x-select-input>
            </div>
            <div>
                <x-input-label for="pinned" value="Pinned" />
                <x-select-input id="pinned" name="pinned" class="mt-1 block w-full">
                    <option value="">Any</option>
                    <option value="1" @selected(($filters['pinned'] ?? '') === '1')>Pinned only</option>
                    <option value="0" @selected(($filters['pinned'] ?? '') === '0')>Not pinned</option>
                </x-select-input>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line-subtle pt-3 sm:col-span-2 lg:col-span-5">
                <x-primary-button type="submit" icon="filter">Apply filters</x-primary-button>
                <x-link-button variant="ghost" href="{{ route('knowledge.notes.index') }}" icon="rotate-ccw">Reset</x-link-button>
            </div>
        </form>

        @if ($notes->isEmpty())
            <div class="card p-5">
                <x-empty-state title="No notes found" description="Create a note to keep an idea, checklist, or bookmark close at hand.">
                    <x-slot:action>
                        <x-link-button variant="primary" href="{{ route('knowledge.notes.create') }}"><x-icon name="plus" class="h-4 w-4" />New note</x-link-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($notes as $note)
                    <article class="card card-hover flex flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="text-base font-semibold leading-snug text-ink">
                                <a href="{{ route('knowledge.notes.show', $note) }}" class="rounded-sm transition hover:text-accent-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">{{ $note->title }}</a>
                            </h2>
                            @if ($note->is_pinned)
                                <x-status-badge color="amber"><x-icon name="pin" class="h-3.5 w-3.5" />Pinned</x-status-badge>
                            @endif
                        </div>

                        @if ($note->body)
                            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink-muted">{{ Str::limit($note->body, 180) }}</p>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            @if ($note->category)
                                <x-status-badge color="brand"><x-icon name="folder" class="h-3.5 w-3.5" />{{ $note->category->name }}</x-status-badge>
                            @endif
                            @foreach ($note->tags as $tag)
                                <x-status-badge>#{{ $tag->name }}</x-status-badge>
                            @endforeach
                        </div>

                        <div class="mt-auto flex items-center justify-between gap-3 pt-5">
                            <span class="text-xs text-ink-muted">Updated {{ $note->updated_at->diffForHumans() }}</span>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('knowledge.notes.edit', $note) }}" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80"><x-icon name="pencil" class="h-3.5 w-3.5" />Edit</a>
                                <form method="POST" action="{{ route('knowledge.notes.pin', $note) }}" x-data="submitForm()" x-on:submit="submit($event)">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line bg-surface-muted px-1.5 py-0 text-xs font-semibold text-ink-muted transition hover:bg-surface-subtle hover:text-ink disabled:opacity-60" x-bind:disabled="submitting"><x-icon :name="$note->is_pinned ? 'pin-off' : 'pin'" class="h-3.5 w-3.5" />{{ $note->is_pinned ? 'Unpin' : 'Pin' }}</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>{{ $notes->links() }}</div>
        @endif
    </div>
</x-app-layout>
