@use('Illuminate\Support\Str')

<x-app-layout>
    <x-slot name="title">{{ __('Categories & tags') }} · {{ __('Notes') }} · {{ config('app.name') }}</x-slot>

    <x-page-header title="Categories &amp; tags" description="Group notes so they stay easy to find.">
        <x-slot:actions>
            <x-link-button variant="secondary" href="{{ route('knowledge.notes.index') }}" icon="arrow-left">{{ __('Back to notes') }}</x-link-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <!-- Note categories -->
        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-semibold text-ink">{{ __('Categories') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('A note can belong to one category.') }}</p>

            <form method="POST" action="{{ route('knowledge.categories.store') }}" class="mt-4 flex flex-wrap items-end gap-3" x-data="submitForm()" x-on:submit="submit($event)">
                @csrf
                <div class="min-w-0 flex-1">
                    <x-input-label for="category_name" value="New category" />
                    <x-text-input id="category_name" name="name" type="text" class="mt-1 block w-full" placeholder="{{ __('e.g. Ideas') }}" maxlength="100" required />
                </div>
                <x-primary-button icon="plus">{{ __('Add') }}</x-primary-button>
            </form>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />

            @if ($categories->isEmpty())
                <p class="mt-5 rounded-lg border border-dashed border-line px-4 py-6 text-center text-sm text-ink-muted">{{ __('No categories yet.') }}</p>
            @else
                <ul class="mt-5 divide-y divide-line-subtle">
                    @foreach ($categories as $category)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <form method="POST" action="{{ route('knowledge.categories.update', $category) }}" class="flex min-w-0 flex-1 items-center gap-2" x-data="submitForm()" x-on:submit="submit($event)">
                                @csrf
                                @method('PUT')
                                <label for="category-{{ $category->id }}" class="sr-only">{{ __('Category name') }}</label>
                                <x-text-input id="category-{{ $category->id }}" name="name" type="text" class="block w-full max-w-xs" :value="$category->name" maxlength="100" required />
                                <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-line-subtle bg-accent-soft px-1.5 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80 disabled:opacity-60" x-bind:disabled="submitting"><x-icon name="check" class="h-3.5 w-3.5" />{{ __('Save') }}</button>
                            </form>
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-ink-muted">{{ $category->notes_count }} {{ Str::plural('note', $category->notes_count) }}</span>
                                <form method="POST" action="{{ route('knowledge.categories.destroy', $category) }}" x-data="submitForm(@js(__('Delete this category? Its notes will become uncategorized.')))" x-on:submit="submit($event)">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting"><x-icon name="trash-2" class="h-3.5 w-3.5" />{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <!-- Tags -->
        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-semibold text-ink">{{ __('Tags') }}</h2>
            <p class="mt-1 text-sm text-ink-muted">{{ __('Tags are created when you add them to a note. Delete a tag to remove it from every note.') }}</p>

            @if ($tags->isEmpty())
                <p class="mt-5 rounded-lg border border-dashed border-line px-4 py-6 text-center text-sm text-ink-muted">{{ __('No tags yet.') }}</p>
            @else
                <ul class="mt-5 divide-y divide-line-subtle">
                    @foreach ($tags as $tag)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <span class="text-sm font-medium text-ink">#{{ $tag->name }} <span class="font-normal text-ink-muted">({{ $tag->notes_count }} {{ Str::plural('note', $tag->notes_count) }})</span></span>
                            <form method="POST" action="{{ route('knowledge.tags.destroy', $tag) }}" x-data="submitForm(@js(__('Delete this tag from all notes?')))" x-on:submit="submit($event)">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-7 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-1.5 py-0 text-xs font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting"><x-icon name="trash-2" class="h-3.5 w-3.5" />{{ __('Delete') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
