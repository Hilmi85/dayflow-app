<x-app-layout>
    <x-slot name="title">Edit budget · Finance · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Edit budget" description="Adjust this monthly limit." />
        @include('finance.budgets._form')
    </div>
</x-app-layout>
