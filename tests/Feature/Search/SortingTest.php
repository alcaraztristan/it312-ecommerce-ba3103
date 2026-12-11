<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SortingTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        // Other test classes may seed the shared in-memory database.
        Product::query()->delete();
        $this->category = Category::create(['name' => 'Test category', 'slug' => 'test-category']);
        $this->product('Coffee expensive', 300, '2026-01-01 12:00:00');
        $this->product('Coffee cheap', 100, '2026-01-03 12:00:00');
        $this->product('Tea medium', 200, '2026-01-02 12:00:00');
        $this->product('Hidden coffee', 1, '2026-01-04 12:00:00')->update(['is_active' => false]);
    }

    private function product(string $name, int $price, string $createdAt): Product
    {
        $product = $this->category->products()->create([
            'name' => $name, 'slug' => str($name)->slug()->toString(),
            'price' => $price, 'is_active' => true,
        ]);
        $product->forceFill(['created_at' => $createdAt])->save();

        return $product;
    }

    public function test_all_sort_options_order_active_products_correctly(): void
    {
        $orders = [
            'price_asc' => ['Coffee cheap', 'Tea medium', 'Coffee expensive'],
            'price_desc' => ['Coffee expensive', 'Tea medium', 'Coffee cheap'],
            'newest' => ['Coffee cheap', 'Tea medium', 'Coffee expensive'],
        ];

        foreach ($orders as $sort => $expected) {
            $response = $this->get('/search?sort='.$sort)->assertOk();
            $this->assertSame($expected, $response->viewData('products')->pluck('name')->all());
            $response->assertSeeInOrder($expected)->assertDontSee('Hidden coffee');
            $this->assertMatchesRegularExpression(
                '/<option value="'.$sort.'"\s+selected[^>]*>/', $response->getContent()
            );
        }
    }

    public function test_missing_or_blank_sort_defaults_to_newest(): void
    {
        foreach (['/search', '/search?sort='] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertSame(
                ['Coffee cheap', 'Tea medium', 'Coffee expensive'],
                $response->viewData('products')->pluck('name')->all()
            );
            $this->assertMatchesRegularExpression(
                '/<option value="newest"\s+selected[^>]*>/', $response->getContent()
            );
        }
    }

    public function test_keyword_search_and_sorting_work_together(): void
    {
        $response = $this->get('/search?q=Coffee&sort=price_asc')->assertOk();
        $this->assertSame(
            ['Coffee cheap', 'Coffee expensive'], $response->viewData('products')->pluck('name')->all()
        );
        $response->assertDontSee('Tea medium')->assertDontSee('Hidden coffee');
    }

    public function test_invalid_sort_values_are_rejected(): void
    {
        foreach (['invalid', 'price', ['price_asc']] as $sort) {
            $this->from('/search')->get('/search?'.http_build_query(['sort' => $sort]))
                ->assertRedirect('/search')->assertSessionHasErrors('sort');
        }
    }

    public function test_validation_error_is_displayed_after_redirect(): void
    {
        $this->from('/search')->followingRedirects()->get('/search?sort=invalid')
            ->assertOk()->assertSee('The selected sort is invalid.');
    }

    public function test_sort_and_keyword_are_retained_across_pages(): void
    {
        for ($number = 1; $number <= 13; $number++) {
            $this->product('Paged item '.$number, $number * 10, '2026-01-01 12:00:00');
        }

        $response = $this->get('/search?q=Paged&sort=price_asc')->assertOk();
        $products = $response->viewData('products');
        $this->assertSame(13, $products->total());
        $this->assertCount(12, $products);
        parse_str(parse_url($products->nextPageUrl(), PHP_URL_QUERY), $query);
        $this->assertSame('price_asc', $query['sort']);
        $this->assertSame('Paged', $query['q']);
        $this->get($products->nextPageUrl())->assertOk()
            ->assertViewHas('products', fn ($items) => $items->count() === 1
                && $items->first()->name === 'Paged item 13');
    }

    public function test_equal_sort_values_have_a_consistent_order(): void
    {
        $first = $this->product('Tie first', 500, '2026-01-05 12:00:00');
        $second = $this->product('Tie second', 500, '2026-01-05 12:00:00');

        foreach (['price_asc', 'price_desc', 'newest'] as $sort) {
            $response = $this->get('/search?q=Tie&sort='.$sort)->assertOk();
            $this->assertSame([$second->id, $first->id], $response->viewData('products')->pluck('id')->all());
        }
    }
}
