<x-error-summary />

<form method="POST"
      action="{{ $note->exists ? route('knowledge.notes.update', $note) : route('knowledge.notes.store') }}"
      class="card max-w-3xl space-y-5 p-5 sm:p-6"
      x-data="submitForm()" x-on:submit="submit($event)">
    @csrf
    @if ($note->exists)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="title" value="Title" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $note->title)" maxlength="200" required />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="note_category_id" value="Category" />
            <x-select-input id="note_category_id" name="note_category_id" class="mt-1 block w-full">
                <option value="">{{ __('Uncategorized') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('note_category_id', $note->note_category_id) === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </x-select-input>
            <x-input-error :messages="$errors->get('note_category_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="tags" value="Tags" />
            <x-text-input id="tags" name="tags" type="text" class="mt-1 block w-full" :value="old('tags', $note->exists ? $note->tags->pluck('name')->implode(', ') : '')" list="tag-suggestions" placeholder="{{ __('work, ideas, reading') }}" />
            <datalist id="tag-suggestions">
                @foreach ($tagNames as $tagName)
                    <option value="{{ $tagName }}"></option>
                @endforeach
            </datalist>
            <p class="mt-1 text-xs text-ink-muted">{{ __('Separate tags with commas. New tags are created automatically.') }}</p>
            <x-input-error :messages="$errors->get('tags')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="bookmarked_url" value="Bookmark URL (optional)" />
        <x-text-input id="bookmarked_url" name="bookmarked_url" type="url" class="mt-1 block w-full" :value="old('bookmarked_url', $note->bookmarked_url)" placeholder="https://example.com/article" />
        <p class="mt-1 text-xs text-ink-muted">{{ __('Optional. Leave blank if you do not want to save a link.') }}</p>
        <x-input-error :messages="$errors->get('bookmarked_url')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="body" value="Note" />
        <x-textarea-input id="body" name="body" rows="12" class="mt-1 block w-full" placeholder="{{ __('Write your note...') }}">{{ old('body', $note->body) }}</x-textarea-input>
        <x-input-error :messages="$errors->get('body')" class="mt-2" />
    </div>

    <div>
        <input type="hidden" name="is_pinned" value="0">
        <label for="is_pinned" class="inline-flex items-center gap-2 text-sm text-ink-muted">
            <input id="is_pinned" type="checkbox" name="is_pinned" value="1" class="checkbox" @checked(old('is_pinned', $note->is_pinned ?? false))>
            <span>{{ __('Pin this note to the top') }}</span>
        </label>
    </div>

    <div class="flex items-center gap-3">
        <x-primary-button :icon="$note->exists ? 'check' : 'plus'">{{ __($note->exists ? 'Save changes' : 'Save note') }}</x-primary-button>
        <x-link-button variant="ghost" href="{{ $note->exists ? route('knowledge.notes.show', $note) : route('knowledge.notes.index') }}" icon="x">{{ __('Cancel') }}</x-link-button>
    </div>
</form>
