@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto p-6">
    <h1 class="text-xl font-bold mb-4">Food Brands</h1>

    @if(session('status'))
        <div class="mb-4 text-green-600">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.food.store') }}" enctype="multipart/form-data" class="flex flex-wrap gap-2 mb-6">
        @csrf
        <input type="text" name="name" placeholder="Brand name" required class="border rounded px-3 py-2 flex-1 min-w-[160px]">
        <input type="number" name="price" placeholder="Price" step="0.01" min="0" required class="border rounded px-3 py-2 w-32">
        <input type="file" name="image" accept="image/*" class="border rounded px-3 py-2 text-sm">
        <button class="bg-blue-600 text-white px-4 py-2 rounded">Add</button>
    </form>

    <table class="w-full text-sm">
        <thead>
            <tr class="border-b">
                <th class="text-left py-2">Image</th>
                <th class="text-left py-2">Name</th>
                <th class="text-left py-2">Price</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach($brands as $brand)
                <tr class="border-b">
                    <td class="py-2">
                        @if($brand->image)
                            <img src="{{ asset('storage/' . $brand->image) }}" alt="" class="w-10 h-10 rounded object-cover">
                        @else
                            <div class="w-10 h-10 rounded bg-gray-100 flex items-center justify-center text-xs text-gray-400">—</div>
                        @endif
                    </td>
                    <td class="py-2">{{ $brand->name }}</td>
                    <td class="py-2">₦{{ number_format($brand->price, 2) }}</td>
                    <td class="py-2 text-right">
                        <form method="POST" action="{{ route('admin.food.destroy', $brand) }}" class="inline">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-xs">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection