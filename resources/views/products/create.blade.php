<x-app-layout>
    <x-slot name="header">Add Product</x-slot>

    <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" style="max-width:820px;">
        @csrf
        @include('products._form')
        <button type="submit" class="btn">Save product</button>
        <a href="{{ route('products.index') }}" class="btn btn-light">Cancel</a>
    </form>
</x-app-layout>