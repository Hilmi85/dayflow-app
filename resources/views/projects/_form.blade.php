<x-error-summary />

<form method="POST"
      action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}"
      class="card max-w-2xl space-y-5 p-5 sm:p-6"
      x-data="submitForm()" x-on:submit="submit($event)">
    @csrf
    @if ($project->exists)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="title" value="Title" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $project->title)" maxlength="150" required />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" value="Description (optional)" />
        <x-textarea-input id="description" name="description" rows="4" class="mt-1 block w-full">{{ old('description', $project->description) }}</x-textarea-input>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="status" value="Status" />
            <x-select-input id="status" name="status" class="mt-1 block w-full" required>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $project->status?->value ?? 'planned') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-select-input>
            <x-input-error :messages="$errors->get('status')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="deadline" value="Deadline (optional)" />
            <x-text-input id="deadline" name="deadline" type="date" class="mt-1 block w-full" :value="old('deadline', $project->deadline?->format('Y-m-d'))" />
            <x-input-error :messages="$errors->get('deadline')" class="mt-2" />
        </div>
    </div>

    <div class="flex items-center gap-3">
        <x-primary-button :icon="$project->exists ? 'check' : 'plus'">{{ __($project->exists ? 'Save changes' : 'Create project') }}</x-primary-button>
        <x-link-button variant="ghost" href="{{ $project->exists ? route('projects.show', $project) : route('projects.index') }}" icon="x">{{ __('Cancel') }}</x-link-button>
    </div>
</form>
