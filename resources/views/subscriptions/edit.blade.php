<x-app-layout>
    <x-slot name="title">Edit subscription · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Edit subscription" description="Update price, billing cycle, status, or next payment date." />
        @include('subscriptions._form')
    </div>
</x-app-layout>
