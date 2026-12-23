<x-app-layout>
    <x-slot name="title">Edit transaction · Finance · {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <x-page-header title="Edit transaction" description="Update the details of this transaction." />
        @include('finance.transactions._form')
    </div>
</x-app-layout>
