<x-app-layout>
    <x-slot name="header">Add Customer</x-slot>

    <form method="POST" action="{{ route('customers.store') }}" style="max-width:820px;">
        @csrf
        @include('customers._form')
        <button type="submit" class="btn">Save customer</button>
        <a href="{{ route('customers.index') }}" class="btn btn-light">Cancel</a>
    </form>
</x-app-layout>