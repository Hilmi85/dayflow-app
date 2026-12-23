<x-app-layout>
    <x-slot name="title">Add transaction · Finance · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Add transaction" description="Record an income or expense." />
        @include('finance.transactions._form')
    </div>
</x-app-layout>
