@extends('layouts.app')

@section('title', 'Manage categories')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <a href="{{ route('admin.dashboard') }}" class="text-sm underline">Back to admin dashboard</a>
        <h1 class="text-2xl font-bold mt-2">Manage categories</h1>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">
        Create category
    </a>
</div>

<p class="text-sm text-gray-600 mb-4">
    Categories with products cannot be deleted. If an empty parent category is deleted, its children become top-level categories.
</p>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Categories and their parent categories, product counts, and management actions</caption>
        <thead class="bg-gray-100">
            <tr>
                <th scope="col" class="px-4 py-3">Name</th>
                <th scope="col" class="px-4 py-3">Slug</th>
                <th scope="col" class="px-4 py-3">Parent</th>
                <th scope="col" class="px-4 py-3">Products</th>
                <th scope="col" class="px-4 py-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categories as $category)
                <tr class="border-t">
                    <th scope="row" class="px-4 py-3 font-medium">{{ $category->name }}</th>
                    <td class="px-4 py-3">{{ $category->slug }}</td>
                    <td class="px-4 py-3">{{ $category->parent?->name ?? 'None' }}</td>
                    <td class="px-4 py-3">{{ $category->products_count }}</td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="{{ route('admin.categories.edit', $category) }}"
                               aria-label="Edit {{ $category->name }}" class="underline">Edit</a>
                            @if ($category->products_count > 0)
                                <span class="text-gray-500">Delete unavailable: has products</span>
                            @else
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                      onsubmit="return confirm('Delete this category? Any child categories will become top-level categories.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Delete {{ $category->name }}"
                                            class="text-red-700 underline">Delete</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-gray-500">No categories yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $categories->links() }}</div>
@endsection
