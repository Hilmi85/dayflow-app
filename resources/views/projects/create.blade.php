<x-app-layout>
    <x-slot name="title">New project · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="New project" description="Set up a project and start adding tasks." />
        @include('projects._form')
    </div>
</x-app-layout>
