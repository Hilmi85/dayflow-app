<x-app-layout>
    <x-slot name="title">Add budget · Finance · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Add budget" description="Set a monthly spending limit." />
        @include('finance.budgets._form')
    </div>
</x-app-layout>
