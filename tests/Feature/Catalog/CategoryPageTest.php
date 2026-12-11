<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_product_list_links_to_categories_using_slugs(): void
    {
        $response = $this->get('/products')->assertOk()->assertSee('All products');

        foreach (Category::all() as $category) {
            $response->assertSee('href="'.url('/categories/'.$category->slug).'"', false);
        }
    }

    public function test_category_page_shows_its_heading_and_only_its_active_products(): void
    {
        $category = Category::where('slug', 'coffee')->firstOrFail();
        $hiddenProduct = $category->products()->firstOrFail();
        $hiddenProduct->update(['is_active' => false]);

        $response = $this->get('/categories/coffee')
            ->assertOk()
            ->assertViewHas('category', fn ($selected) => $selected->id === $category->id)
            ->assertSee('>Coffee</h1>', false)
            ->assertDontSee($hiddenProduct->name);

        foreach ($category->products()->active()->get() as $product) {
            $response->assertSee($product->name);
        }

        foreach (Product::where('category_id', '!=', $category->id)->get() as $product) {
            $response->assertDontSee($product->name);
        }
    }

    public function test_category_products_are_paginated(): void
    {
        $category = Category::create(['name' => 'Pagination', 'slug' => 'pagination']);

        for ($number = 1; $number <= 13; $number++) {
            $category->products()->create([
                'name' => 'Paged product '.$number,
                'slug' => 'paged-product-'.$number,
                'price' => 100,
                'is_active' => true,
            ])->forceFill(['created_at' => now()->subMinutes($number)])->save();
        }

        $this->get('/categories/pagination')
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 13
                && $products->count() === 12 && $products->hasMorePages())
            ->assertSee('Paged product 12')
            ->assertDontSee('Paged product 13');

        $this->get('/categories/pagination?page=2')
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->currentPage() === 2
                && $products->count() === 1)
            ->assertSee('Paged product 13')
            ->assertDontSee('Paged product 12');
    }

    public function test_empty_category_shows_an_empty_state(): void
    {
        Category::create(['name' => 'Empty category', 'slug' => 'empty-category']);

        $this->get('/categories/empty-category')
            ->assertOk()
            ->assertSee('>Empty category</h1>', false)
            ->assertSee('No products yet.');
    }

    public function test_unknown_category_slug_returns_404(): void
    {
        $this->get('/categories/not-a-real-category')->assertNotFound();
    }
}
