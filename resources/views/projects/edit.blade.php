<x-app-layout>
    <x-slot name="title">Edit project · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Edit project" description="Update project details, status, or deadline." />
        @include('projects._form')
    </div>
</x-app-layout>
