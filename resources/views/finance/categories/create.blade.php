<x-app-layout>
    <x-slot name="title">Add category · Finance · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Add category" description="Create a category for income or expenses." />
        @include('finance.categories._form')
    </div>
</x-app-layout>
