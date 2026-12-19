<x-app-layout>
    <x-slot name="header">Edit Product</x-slot>

    <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data" style="max-width:820px;">
        @csrf
        @method('PUT')
        @include('products._form')
        <button type="submit" class="btn">Update product</button>
        <a href="{{ route('products.index') }}" class="btn btn-light">Cancel</a>
    </form>
</x-app-layout>