@extends('layouts.app')

@section('title', 'Edit category')

@section('content')
<div class="max-w-xl">
    <a href="{{ route('admin.categories.index') }}" class="text-sm underline">Back to categories</a>
    <h1 class="text-2xl font-bold mt-2 mb-6">Edit category: {{ $category->name }}</h1>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="bg-white rounded shadow p-6 space-y-5">
        @csrf
        @method('PUT')
        @include('catalog::admin.categories._fields')

        <p class="text-sm text-gray-600">Renaming this category also updates its URL slug.</p>

        <div class="flex items-center gap-4">
            <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">Save changes</button>
            <a href="{{ route('admin.categories.index') }}" class="underline">Cancel</a>
        </div>
    </form>
</div>
@endsection
