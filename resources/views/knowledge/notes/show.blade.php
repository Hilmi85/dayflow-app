<x-app-layout>
    <x-slot name="title">{{ $note->title }} · {{ __('Notes') }} · {{ config('app.name') }}</x-slot>

    <div class="max-w-3xl space-y-6">
        <div>
            <a href="{{ route('knowledge.notes.index') }}" class="inline-flex min-h-7 items-center gap-1 rounded-md bg-accent-soft px-2 py-0 text-xs font-semibold text-accent-soft-ink transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                {{ __('All notes') }}
            </a>
        </div>

        <article class="card p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ $note->title }}</h1>
                @if ($note->is_pinned)
                    <x-status-badge color="amber">
                        <x-icon name="pin" class="h-3.5 w-3.5" />
                        {{ __('Pinned') }}
                    </x-status-badge>
                @endif
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($note->category)
                    <x-status-badge color="brand">
                        <x-icon name="folder" class="h-3.5 w-3.5" />
                        {{ $note->category->name }}
                    </x-status-badge>
                @endif
                @foreach ($note->tags as $tag)
                    <x-status-badge>#{{ $tag->name }}</x-status-badge>
                @endforeach
            </div>

            @if ($note->bookmarked_url)
                <p class="mt-4 text-sm">
                    <a href="{{ $note->bookmarked_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 break-all font-medium text-accent underline underline-offset-2 hover:text-accent-hover">
                        <x-icon name="external-link" class="h-4 w-4" />
                        {{ $note->bookmarked_url }}
                    </a>
                </p>
            @endif

            <div class="mt-5 whitespace-pre-line text-sm leading-relaxed text-ink">{{ $note->body ?: __('No content yet.') }}</div>

            <p class="mt-6 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                <x-icon name="clock" class="h-3.5 w-3.5" />
                {{ __('Created :date. Updated :updated', ['date' => $note->created_at->locale(app()->getLocale())->translatedFormat('j M Y, H:i'), 'updated' => $note->updated_at->locale(app()->getLocale())->translatedFormat('j M Y, H:i')]) }}
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line-subtle pt-4">
                <x-link-button variant="primary" href="{{ route('knowledge.notes.edit', $note) }}">
                    <x-icon name="pencil" class="h-4 w-4" />
                    {{ __('Edit') }}
                </x-link-button>
                <form method="POST" action="{{ route('knowledge.notes.pin', $note) }}" x-data="submitForm()" x-on:submit="submit($event)">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex min-h-8 items-center justify-center gap-1 rounded-md border border-line bg-surface-muted px-2 py-0 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-subtle focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:cursor-not-allowed disabled:opacity-60" x-bind:disabled="submitting">
                        <x-icon :name="$note->is_pinned ? 'pin-off' : 'pin'" class="h-3.5 w-3.5" />
                        {{ __($note->is_pinned ? 'Unpin' : 'Pin') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('knowledge.notes.destroy', $note) }}" class="ms-auto" x-data="submitForm(@js(__('Delete this note?')))" x-on:submit="submit($event)">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex min-h-8 items-center gap-1 rounded-md border border-danger-line bg-danger-soft px-2 py-0 text-sm font-semibold text-danger-soft-ink transition hover:bg-danger-line disabled:opacity-60" x-bind:disabled="submitting">
                        <x-icon name="trash-2" class="h-3.5 w-3.5" />
                        Delete note
                    </button>
                </form>
            </div>
        </article>
    </div>
</x-app-layout>
