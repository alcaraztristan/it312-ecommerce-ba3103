<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryFilterTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_category_filter_shows_only_active_products_in_that_category(): void
    {
        $category = Category::where('slug', 'coffee')->firstOrFail();
        $hidden = $category->products()->firstOrFail();
        $hidden->update(['is_active' => false]);

        $response = $this->get('/search?category_id='.$category->id)->assertOk();
        $expected = $category->products()->active()->pluck('id')->sort()->values()->all();
        $actual = $response->viewData('products')->getCollection()->pluck('id')->sort()->values()->all();

        $this->assertSame($expected, $actual);
        $response->assertDontSee($hidden->name);
        $this->assertMatchesRegularExpression(
            '/<option value="'.$category->id.'"\s+selected[^>]*>\s*Coffee\s*<\/option>/',
            $response->getContent()
        );
    }

    public function test_keyword_and_category_must_both_match(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();
        $snacks = Category::where('slug', 'snacks')->firstOrFail();
        $snacks->products()->create([
            'name' => 'Unrelated product', 'slug' => 'unrelated-product',
            'description' => 'Barako flavor', 'price' => 100, 'is_active' => true,
        ]);

        $this->get('/search?q=Barako&category_id='.$coffee->id)
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertDontSee('Unrelated product')
            ->assertDontSee('Benguet Arabica 250g')
            ->assertViewHas('products', fn ($products) => $products->total() === 1);
    }

    public function test_blank_category_allows_products_from_all_categories(): void
    {
        $this->get('/search?category_id=')
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertSee('Dried Mangoes 200g')
            ->assertViewHas('products', fn ($products) => $products->total() === 12);
    }

    public function test_invalid_category_input_shows_validation_errors(): void
    {
        foreach (['invalid', '999999', '-1', '1.5', ['1']] as $invalid) {
            $this->from('/search')->get('/search?'.http_build_query(['category_id' => $invalid]))
                ->assertRedirect('/search')
                ->assertSessionHasErrors('category_id');

        }
    }

    public function test_category_filter_is_retained_when_paginating(): void
    {
        $category = Category::create(['name' => 'Pagination', 'slug' => 'pagination']);
        for ($number = 1; $number <= 13; $number++) {
            $category->products()->create([
                'name' => 'Search item '.$number, 'slug' => 'search-item-'.$number,
                'price' => 100, 'is_active' => true,
            ]);
        }

        $response = $this->get('/search?q=Search&category_id='.$category->id)->assertOk();
        $products = $response->viewData('products');
        $this->assertSame(13, $products->total());
        $this->assertCount(12, $products);
        parse_str(parse_url($products->nextPageUrl(), PHP_URL_QUERY), $nextQuery);
        $this->assertSame((string) $category->id, $nextQuery['category_id']);
        $this->assertSame('Search', $nextQuery['q']);

        $secondPage = $this->get($products->nextPageUrl())->assertOk()->viewData('products');
        $this->assertCount(1, $secondPage);
        $this->assertEmpty(array_intersect($products->pluck('id')->all(), $secondPage->pluck('id')->all()));
        $this->assertSame($category->id, $secondPage->first()->category_id);
    }

    public function test_category_with_no_matching_keyword_returns_no_products(): void
    {
        $coffee = Category::where('slug', 'coffee')->firstOrFail();
        $this->get('/search?q=Mangoes&category_id='.$coffee->id)
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 0)
            ->assertDontSee('Dried Mangoes 200g');
    }
}
