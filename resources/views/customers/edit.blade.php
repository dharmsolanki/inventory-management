<x-app-layout>
    <x-slot name="header">Edit Customer</x-slot>

    <form method="POST" action="{{ route('customers.update', $customer) }}" style="max-width:820px;">
        @csrf
        @method('PUT')
        @include('customers._form')
        <button type="submit" class="btn">Update customer</button>
        <a href="{{ route('customers.index') }}" class="btn btn-light">Cancel</a>
    </form>
</x-app-layout>