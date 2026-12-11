<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->latest()->orderByDesc('id')->paginate(12);

        return view('catalog::admin.products.index', compact('products'));
    }

    public function create()
    {
        $product = new Product(['stock' => 0, 'is_active' => true]);
        $categories = Category::orderBy('name')->get();

        return view('catalog::admin.products.create', compact('product', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedProduct($request, true);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $this->saveProduct(new Product, $data);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('catalog::admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validatedProduct($request);
        if ($data['name'] !== $product->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $product);
        }

        // Existing stock is owned by Inventory; only validated catalog fields are updated.
        $this->saveProduct($product, $data);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        // Preserve product references in orders and carts by deactivating instead of deleting.
        $product->update(['is_active' => false]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deactivated successfully.');
    }

    private function saveProduct(Product $product, array $data): void
    {
        $upload = $data['image'] ?? null;
        unset($data['image']);
        $oldImage = $product->image;
        $newImage = null;

        if ($upload !== null) {
            $newImage = $upload->store('products', 'public');
            if ($newImage === false) {
                throw ValidationException::withMessages(['image' => 'The image could not be saved. Please try again.']);
            }
            $data['image'] = $newImage;
        }

        try {
            $product->fill($data)->save();
        } catch (\Throwable $exception) {
            if ($newImage !== null) {
                Storage::disk('public')->delete($newImage);
            }
            throw $exception;
        }

        // Remove a replaced upload only after its new database record is saved.
        if ($newImage !== null && $oldImage && str_starts_with($oldImage, 'products/')) {
            Storage::disk('public')->delete($oldImage);
        }
    }

    private function validatedProduct(Request $request, bool $creating = false): array
    {
        $rules = [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999.99'],
            'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:2048'],
        ];
        if ($creating) {
            $rules['stock'] = ['required', 'integer', 'min:0', 'max:2147483647'];
        }

        return $request->validate($rules);
    }

    private function uniqueSlug(string $name, ?Product $product = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::where('slug', $slug)
            ->when($product, fn ($query) => $query->where('id', '!=', $product->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
