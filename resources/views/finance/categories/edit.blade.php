<x-app-layout>
    <x-slot name="title">Edit category · Finance · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Edit category" description="Rename this category or adjust its type." />
        @include('finance.categories._form')
    </div>
</x-app-layout>
