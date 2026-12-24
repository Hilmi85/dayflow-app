<x-app-layout>
    <x-slot name="title">{{ __('Edit note') }} · {{ __('Notes') }} · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Edit note" description="Update the contents of this note." />
        @include('knowledge.notes._form')
    </div>
</x-app-layout>
