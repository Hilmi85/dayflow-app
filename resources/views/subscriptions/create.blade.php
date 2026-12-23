<x-app-layout>
    <x-slot name="title">Add subscription · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Add subscription" description="Track a recurring service and its next payment." />
        @include('subscriptions._form')
    </div>
</x-app-layout>
