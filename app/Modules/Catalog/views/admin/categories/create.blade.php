@extends('layouts.app')

@section('title', 'Create category')

@section('content')
<div class="max-w-xl">
    <a href="{{ route('admin.categories.index') }}" class="text-sm underline">Back to categories</a>
    <h1 class="text-2xl font-bold mt-2 mb-6">Create category</h1>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="bg-white rounded shadow p-6 space-y-5">
        @csrf
        @include('catalog::admin.categories._fields')

        <div class="flex items-center gap-4">
            <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">Create category</button>
            <a href="{{ route('admin.categories.index') }}" class="underline">Cancel</a>
        </div>
    </form>
</div>
@endsection
