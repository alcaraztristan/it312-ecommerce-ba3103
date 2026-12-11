@php
    $nameValue = old('name', $category->name ?? '');
    $parentValue = old('parent_id', $category->parent_id ?? '');
@endphp

<div>
    <label for="name" class="block font-medium mb-1">Category name</label>
    <input id="name" name="name" type="text" required maxlength="200"
           value="{{ is_string($nameValue) ? $nameValue : '' }}"
           aria-describedby="name-help" @error('name') aria-invalid="true" @enderror
           class="w-full border rounded px-3 py-2">
    <p id="name-help" class="text-sm text-gray-600 mt-1">A unique URL slug is generated from the name.</p>
    @error('name')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="parent_id" class="block font-medium mb-1">Parent category (optional)</label>
    <select id="parent_id" name="parent_id" aria-describedby="parent-help"
            @error('parent_id') aria-invalid="true" @enderror
            class="w-full border rounded px-3 py-2">
        <option value="">None (top-level category)</option>
        @foreach ($parents as $parent)
            <option value="{{ $parent->id }}"
                @selected(is_scalar($parentValue) && (string) $parentValue === (string) $parent->id)>
                {{ $parent->name }}
            </option>
        @endforeach
    </select>
    <p id="parent-help" class="text-sm text-gray-600 mt-1">Leave as None for a top-level category. A category cannot be its own parent or belong under its descendants.</p>
    @error('parent_id')
        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
    @enderror
</div>
