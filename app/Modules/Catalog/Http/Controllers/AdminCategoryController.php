<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('parent')->withCount('products')
            ->orderBy('name')->paginate(12);

        return view('catalog::admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $category = new Category;
        $parents = Category::orderBy('name')->get();

        return view('catalog::admin.categories.create', compact('category', 'parents'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedCategory($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        Category::create($data);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(Category $category)
    {
        $parents = Category::where('id', '!=', $category->id)->orderBy('name')->get();

        return view('catalog::admin.categories.edit', compact('category', 'parents'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validatedCategory($request, $category);
        if ($data['name'] !== $category->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $category);
        }
        $category->update($data);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        // Include inactive products: deleting their category would cascade to them too.
        if ($category->products()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'Cannot delete a category that has products.');
        }

        // The existing foreign key sets child categories' parent_id to null.
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted. Any child categories are now top-level categories.');
    }

    private function validatedCategory(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $data['parent_id'] = $data['parent_id'] ?? null;

        if ($category && $data['parent_id'] !== null) {
            $parent = Category::find($data['parent_id']);
            $visited = [];
            while ($parent) {
                if ($parent->id === $category->id || isset($visited[$parent->id])) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'The parent cannot be this category or one of its descendants.',
                    ]);
                }
                $visited[$parent->id] = true;
                $parent = $parent->parent;
            }
        }

        return $data;
    }

    private function uniqueSlug(string $name, ?Category $category = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (Category::where('slug', $slug)
            ->when($category, fn ($query) => $query->where('id', '!=', $category->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
