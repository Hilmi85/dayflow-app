<x-app-layout>
    <x-slot name="title">{{ __('New note') }} · {{ __('Notes') }} · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="New note" description="Write down an idea, reference, or checkpoint." />
        @include('knowledge.notes._form')
    </div>
</x-app-layout>
